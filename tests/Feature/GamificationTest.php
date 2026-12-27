<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Family\Models\Family;
use App\Domain\Finance\Actions\OpenDepositAction;
use App\Domain\Finance\Actions\TransferWalletToSavingsAction;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Gamification\Models\PlayerAchievement;
use App\Domain\Gamification\Models\XpTransaction;
use App\Domain\Leaderboard\Actions\GenerateFamilyLeaderboardAction;
use App\Domain\Leaderboard\Models\LeaderboardCategory;
use App\Domain\Leaderboard\Models\LeaderboardSnapshot;
use App\Domain\Learning\Models\LearningModule;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Models\Quest;
use App\Models\User;
use Database\Seeders\FinancialFoundationSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\LearningContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GamificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FinancialFoundationSeeder::class,
            LearningContentSeeder::class,
            GamificationSeeder::class,
        ]);
    }

    private function makeChild(string $familyName, string $username, ?User $existingParent = null, ?Family $existingFamily = null): array
    {
        $parent = $existingParent ?? User::factory()->create();
        $family = $existingFamily ?? app(CreateFamilyAction::class)->execute($parent, $familyName);
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => ucfirst($username),
            'login_username' => $username,
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        return [$parent, $family, $player];
    }

    public function test_tc016_and_tc017_learning_awards_xp_once_and_prevents_farming(): void
    {
        [, , $player] = $this->makeChild('Keluarga XP', 'raka');
        $module = LearningModule::query()->with(['lessons', 'quizzes.questions'])->firstOrFail();

        // Selesaikan 2 pelajaran (+25 +25) dan otomatis menyelesaikan 1 modul (+75) => 125 XP (Level 2!).
        foreach ($module->lessons as $lesson) {
            $this->actingAs($player->user)->post("/play/learning/lessons/{$lesson->id}/complete")->assertRedirect();
        }

        $this->assertSame(125, (int) $player->fresh()->total_xp);
        $this->assertSame(2, (int) $player->fresh()->current_level);

        // Ulangi pelajaran yang sama: XP tidak boleh bertambah (TC-017).
        $firstLesson = $module->lessons->first();
        $this->actingAs($player->user)->post("/play/learning/lessons/{$firstLesson->id}/complete")->assertRedirect();
        $this->assertSame(125, (int) $player->fresh()->total_xp);

        // Kerjakan kuis dengan jawaban sempurna (+50 lulus +40 bonus sempurna) => 215 XP.
        $quiz = $module->quizzes->first();
        $answers = [];
        foreach ($quiz->questions as $q) {
            $answers[$q->id] = $q->correct_option;
        }
        $this->actingAs($player->user)->post("/play/learning/quizzes/{$quiz->id}/submit", ['answers' => $answers])->assertRedirect();
        $this->assertSame(215, (int) $player->fresh()->total_xp);

        // Ulangi kuis sempurna yang sama: XP tetap 215 (anti-farming!).
        $this->actingAs($player->user)->post("/play/learning/quizzes/{$quiz->id}/submit", ['answers' => $answers])->assertRedirect();
        $this->assertSame(215, (int) $player->fresh()->total_xp);

        // XP ledger bersifat append-only (tidak boleh diubah/dihapus).
        $xpTx = XpTransaction::query()->firstOrFail();
        try {
            $xpTx->delete();
            $this->fail('Harus melempar ImmutableLedgerException saat delete XP ledger.');
        } catch (ImmutableLedgerException) {
            $this->assertDatabaseHas('xp_transactions', ['id' => $xpTx->id]);
        }

        // Badge otomatis terbuka tanpa duplikasi.
        $this->assertGreaterThanOrEqual(4, PlayerAchievement::query()->where('player_id', $player->id)->count());
        $this->actingAs($player->user)->get('/play/achievements')->assertOk();
    }

    public function test_tc018_quest_completion_and_single_claim_grants_xp_and_vrp_reward(): void
    {
        [$parent, , $playerA] = $this->makeChild('Keluarga Quest A', 'dewi');
        [, , $playerB] = $this->makeChild('Keluarga Quest B', 'andi');

        // Modal awal agar bisa membuka deposito.
        app(GrantManualAllowanceAction::class)->execute($parent, $playerA, 50000, 'Modal', (string) Str::uuid());

        app(OpenDepositAction::class)->execute(
            actor: $playerA->user,
            player: $playerA,
            tenorDays: 7,
            amount: 20000,
            clientIdempotencyKey: (string) Str::uuid(),
        );

        $specialQuest = Quest::query()->where('code', 'special_first_deposit')->firstOrFail();
        $pq = PlayerQuest::query()
            ->where('player_id', $playerA->id)
            ->where('quest_id', $specialQuest->id)
            ->firstOrFail();

        $this->assertSame('completed', $pq->status);

        // Anak lain tidak boleh mengklaim misi milik Dewi.
        $this->actingAs($playerB->user)->post("/play/quests/{$pq->id}/claim")->assertForbidden();

        // Klaim pertama berhasil: +40 bonus deposito + 100 misi = 140 XP dan +VRp10.000 masuk Dompet (30.000 + 10.000 = 40.000).
        $this->actingAs($playerA->user)->post("/play/quests/{$pq->id}/claim")->assertRedirect();
        $this->assertSame('rewarded', $pq->fresh()->status);
        $this->assertSame(140, (int) $playerA->fresh()->total_xp);
        $this->assertSame(40000, (int) Wallet::query()->where('player_id', $playerA->id)->value('cached_balance'));

        // Klaim kedua ditolak: XP & saldo tidak bertambah ganda!
        $this->actingAs($playerA->user)->post("/play/quests/{$pq->id}/claim")->assertSessionHasErrors('quest');
        $this->assertSame(140, (int) $playerA->fresh()->total_xp);
        $this->assertSame(40000, (int) Wallet::query()->where('player_id', $playerA->id)->value('cached_balance'));

        $this->actingAs($playerA->user)->get('/play/quests')->assertOk();
        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc019_leaderboard_is_family_isolated_and_smart_saver_is_proportional(): void
    {
        // Keluarga 1 dengan 2 anak:
        // Kakak menerima 100.000 dan menabung 20.000 (20% Smart Saver, 100.000 Wealth).
        // Adik menerima 20.000 dan menabung 15.000 (75% Smart Saver, 20.000 Wealth).
        [$parent1, $family1, $kakak] = $this->makeChild('Keluarga Satu', 'kakak');
        [, , $adik] = $this->makeChild('Keluarga Satu', 'adik', $parent1, $family1);

        // Keluarga 2 (harus TIDAK muncul di leaderboard keluarga 1!).
        [$parent2, , $orangLain] = $this->makeChild('Keluarga Dua', 'asing');
        app(GrantManualAllowanceAction::class)->execute($parent2, $orangLain, 500000, 'Besar', (string) Str::uuid());

        app(GrantManualAllowanceAction::class)->execute($parent1, $kakak, 100000, 'Uang saku kakak', (string) Str::uuid());
        app(TransferWalletToSavingsAction::class)->execute($kakak->user, $kakak, 20000, (string) Str::uuid());

        app(GrantManualAllowanceAction::class)->execute($parent1, $adik, 20000, 'Uang saku adik', (string) Str::uuid());
        app(TransferWalletToSavingsAction::class)->execute($adik->user, $adik, 15000, (string) Str::uuid());

        app(GenerateFamilyLeaderboardAction::class)->execute($family1);

        $smartSaverCat = LeaderboardCategory::query()->where('code', 'smart_saver')->firstOrFail();
        $smartSnapshot = LeaderboardSnapshot::query()
            ->with('entries')
            ->where('family_id', $family1->id)
            ->where('leaderboard_category_id', $smartSaverCat->id)
            ->firstOrFail();

        $this->assertCount(2, $smartSnapshot->entries);
        $this->assertSame($adik->id, (int) $smartSnapshot->entries->first()->player_id);
        $this->assertSame('75%', $smartSnapshot->entries->first()->display_value);
        $this->assertSame($kakak->id, (int) $smartSnapshot->entries->last()->player_id);
        $this->assertFalse($smartSnapshot->entries->pluck('player_id')->contains($orangLain->id));

        $wealthCat = LeaderboardCategory::query()->where('code', 'wealth_champion')->firstOrFail();
        $wealthSnapshot = LeaderboardSnapshot::query()
            ->with('entries')
            ->where('family_id', $family1->id)
            ->where('leaderboard_category_id', $wealthCat->id)
            ->firstOrFail();

        $this->assertSame($kakak->id, (int) $wealthSnapshot->entries->first()->player_id);

        $this->actingAs($kakak->user)->get('/play/leaderboard')->assertOk();
    }
}
