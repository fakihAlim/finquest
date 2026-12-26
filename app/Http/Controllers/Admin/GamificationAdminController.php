<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Gamification\Models\Achievement;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\Quest;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GamificationAdminController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly XpService $xpService,
    ) {}

    public function index(): Response
    {
        $quests = Quest::query()
            ->withCount('playerQuests')
            ->orderBy('frequency')
            ->orderBy('id')
            ->get()
            ->map(fn (Quest $q) => [
                'id' => $q->id,
                'code' => $q->code,
                'title' => $q->title,
                'description' => $q->description,
                'frequency' => $q->frequency,
                'rule_type' => $q->rule_type,
                'target_value' => (int) $q->target_value,
                'xp_reward' => (int) $q->xp_reward,
                'vrp_reward' => (int) $q->vrp_reward,
                'vrp_reward_label' => CurrencyHelper::formatVrp((int) $q->vrp_reward),
                'is_active' => $q->is_active,
                'player_quests_count' => (int) $q->player_quests_count,
            ]);

        $achievements = Achievement::query()
            ->withCount('awards')
            ->orderBy('id')
            ->get()
            ->map(fn (Achievement $a) => [
                'id' => $a->id,
                'code' => $a->code,
                'title' => $a->title,
                'description' => $a->description,
                'criteria_type' => $a->criteria_type,
                'criteria_value' => (int) $a->criteria_value,
                'badge_color' => $a->badge_color,
                'is_active' => $a->is_active,
                'awards_count' => (int) $a->awards_count,
            ]);

        $players = PlayerProfile::query()
            ->with('family:id,name')
            ->orderBy('display_name')
            ->limit(50)
            ->get()
            ->map(fn (PlayerProfile $p) => [
                'id' => $p->id,
                'display_name' => $p->display_name,
                'family_name' => $p->family?->name ?? '-',
                'total_xp' => (int) $p->total_xp,
                'current_level' => (int) $p->current_level,
            ]);

        return Inertia::render('Admin/Gamification', [
            'quests' => $quests,
            'achievements' => $achievements,
            'players' => $players,
        ]);
    }

    public function storeQuest(Request $request): RedirectResponse
    {
        $validated = $this->validateQuest($request);

        $code = Str::slug($validated['title'], '_').'_'.Str::lower(Str::random(4));
        $quest = Quest::query()->create([...$validated, 'code' => Str::limit($code, 60, ''), 'is_active' => true]);

        $this->auditLogger->log('admin.quest_created', $request->user(), null, $quest, ['code' => $quest->code], $request->ip());

        return back()->with('success', "Template misi \"{$quest->title}\" dibuat.");
    }

    public function updateQuest(Request $request, Quest $quest): RedirectResponse
    {
        $validated = $this->validateQuest($request);
        $quest->update($validated);

        $this->auditLogger->log('admin.quest_updated', $request->user(), null, $quest, [
            'code' => $quest->code,
            'title' => $quest->title,
            'frequency' => $quest->frequency,
            'rule_type' => $quest->rule_type,
            'target_value' => (int) $quest->target_value,
            'xp_reward' => (int) $quest->xp_reward,
            'vrp_reward' => (int) $quest->vrp_reward,
        ], $request->ip());

        return back()->with('success', "Template misi \"{$quest->title}\" diperbarui.");
    }

    public function destroyQuest(Request $request, Quest $quest): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $quest): bool {
            $locked = Quest::query()->whereKey($quest->id)->lockForUpdate()->first();
            if ($locked === null) {
                return false;
            }
            if ($locked->playerQuests()->exists()) {
                return false;
            }

            $meta = ['code' => $locked->code, 'title' => $locked->title];
            $locked->delete();

            $this->auditLogger->log('admin.quest_deleted', $request->user(), null, null, $meta, $request->ip());

            return true;
        });

        if (! $deleted) {
            return back()->with('error', "Template misi \"{$quest->title}\" sudah memiliki riwayat progres anak sehingga tidak dapat dihapus. Nonaktifkan saja agar tidak muncul lagi.");
        }

        return back()->with('success', "Template misi \"{$quest->title}\" berhasil dihapus.");
    }

    public function toggleQuest(Request $request, Quest $quest): RedirectResponse
    {
        $quest->update(['is_active' => ! $quest->is_active]);
        $this->auditLogger->log('admin.quest_toggled', $request->user(), null, $quest, ['is_active' => $quest->is_active], $request->ip());

        return back()->with('success', 'Status misi diperbarui.');
    }

    public function storeAchievement(Request $request): RedirectResponse
    {
        $validated = $this->validateAchievement($request);

        $code = Str::slug($validated['title'], '_').'_'.Str::lower(Str::random(4));
        $ach = Achievement::query()->create([...$validated, 'code' => Str::limit($code, 60, ''), 'is_active' => true]);

        $this->auditLogger->log('admin.achievement_created', $request->user(), null, $ach, ['code' => $ach->code], $request->ip());

        return back()->with('success', "Achievement \"{$ach->title}\" dibuat.");
    }

    public function updateAchievement(Request $request, Achievement $achievement): RedirectResponse
    {
        $validated = $this->validateAchievement($request);
        $achievement->update($validated);

        $this->auditLogger->log('admin.achievement_updated', $request->user(), null, $achievement, [
            'code' => $achievement->code,
            'title' => $achievement->title,
            'criteria_type' => $achievement->criteria_type,
            'criteria_value' => (int) $achievement->criteria_value,
            'badge_color' => $achievement->badge_color,
        ], $request->ip());

        return back()->with('success', "Achievement \"{$achievement->title}\" diperbarui.");
    }

    public function destroyAchievement(Request $request, Achievement $achievement): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($request, $achievement): bool {
            $locked = Achievement::query()->whereKey($achievement->id)->lockForUpdate()->first();
            if ($locked === null) {
                return false;
            }
            if ($locked->awards()->exists()) {
                return false;
            }

            $meta = ['code' => $locked->code, 'title' => $locked->title];
            $locked->delete();

            $this->auditLogger->log('admin.achievement_deleted', $request->user(), null, null, $meta, $request->ip());

            return true;
        });

        if (! $deleted) {
            return back()->with('error', "Achievement \"{$achievement->title}\" sudah diraih anak sehingga tidak dapat dihapus. Nonaktifkan saja agar tidak diberikan lagi.");
        }

        return back()->with('success', "Achievement \"{$achievement->title}\" berhasil dihapus.");
    }

    public function toggleAchievement(Request $request, Achievement $achievement): RedirectResponse
    {
        $achievement->update(['is_active' => ! $achievement->is_active]);
        $this->auditLogger->log('admin.achievement_toggled', $request->user(), null, $achievement, ['is_active' => $achievement->is_active], $request->ip());

        return back()->with('success', 'Status achievement diperbarui.');
    }

    public function adjustXp(Request $request, PlayerProfile $player): RedirectResponse
    {
        $validated = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0', 'between:-5000,5000'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $this->xpService->adjustByAdmin(
            admin: $request->user(),
            player: $player,
            delta: (int) $validated['delta'],
            reason: trim($validated['reason']),
            idempotencyKey: 'admin:xp:'.Str::uuid(),
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Penyesuaian XP untuk {$player->display_name} berhasil dicatat di XP ledger.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateQuest(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'frequency' => ['required', Rule::in(['daily', 'weekly', 'special'])],
            'rule_type' => ['required', Rule::in(['complete_lesson', 'pass_quiz', 'savings_deposit', 'open_deposit', 'complete_module'])],
            'target_value' => ['required', 'integer', 'min:1', 'max:100'],
            'xp_reward' => ['required', 'integer', 'min:0', 'max:5000'],
            'vrp_reward' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAchievement(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'criteria_type' => ['required', Rule::in(['lessons_completed', 'quizzes_passed', 'perfect_quiz', 'savings_deposit_count', 'deposit_opened_count', 'total_xp', 'quests_completed'])],
            'criteria_value' => ['required', 'integer', 'min:1', 'max:100000'],
            'badge_color' => ['required', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
    }
}
