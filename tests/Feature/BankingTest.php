<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Actions\AccrueAllSavingsInterestAction;
use App\Domain\Finance\Actions\AccrueSavingsInterestAction;
use App\Domain\Finance\Actions\OpenDepositAction;
use App\Domain\Finance\Actions\ProcessMatureDepositsAction;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\FinancialFoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BankingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FinancialFoundationSeeder::class);
    }

    private function createFundedChild(int $initialBalance = 200000, string $familyName = 'Keluarga Bank', string $username = 'budi'): array
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, $familyName);
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => ucfirst($username),
            'login_username' => $username,
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        if ($initialBalance > 0) {
            app(GrantManualAllowanceAction::class)->execute(
                parent: $parent,
                player: $player,
                amount: $initialBalance,
                description: 'Modal awal',
                clientIdempotencyKey: (string) Str::uuid(),
            );
        }

        return [$parent, $family, $player];
    }

    public function test_tc009_and_tc010_transfer_wallet_savings_and_reject_overdraw(): void
    {
        [, , $player] = $this->createFundedChild(100000);

        $this->actingAs($player->user)
            ->post('/play/finbank/savings/deposit', [
                'amount' => 60000,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();
        $savings = SavingsAccount::query()->where('player_id', $player->id)->firstOrFail();
        $this->assertSame(40000, (int) $wallet->cached_balance);
        $this->assertSame(60000, (int) $savings->cached_balance);

        // Tarik melebihi saldo tabungan wajib ditolak (TC-010).
        $this->actingAs($player->user)
            ->post('/play/finbank/savings/withdraw', [
                'amount' => 90000,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertSessionHas('error');

        $this->assertSame(60000, (int) $savings->fresh()->cached_balance);
        $this->assertSame(40000, (int) $wallet->fresh()->cached_balance);

        // Setor melebihi saldo dompet juga ditolak.
        $this->actingAs($player->user)
            ->post('/play/finbank/savings/deposit', [
                'amount' => 50000,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertSessionHas('error');

        // Tarik sebagian yang valid berhasil.
        $this->actingAs($player->user)
            ->post('/play/finbank/savings/withdraw', [
                'amount' => 20000,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        $this->assertSame(60000, (int) $wallet->fresh()->cached_balance);
        $this->assertSame(40000, (int) $savings->fresh()->cached_balance);

        // Semua halaman FinBank dapat dirender OK.
        $this->actingAs($player->user)->get('/play/finbank')->assertOk();
        $this->actingAs($player->user)->get('/play/finbank/savings')->assertOk();
        $this->actingAs($player->user)->get('/play/finbank/deposits')->assertOk();
        $this->actingAs($player->user)->get('/play/finbank/transactions')->assertOk();
        $this->actingAs($player->user)->get('/play/finbank/report')->assertOk();

        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc011_tc012_and_tc021_savings_interest_accrual_idempotency_and_catchup(): void
    {
        [, , $player] = $this->createFundedChild(100000);
        $savings = app(ProvisionPlayerSavingsAction::class)->execute($player);

        $this->actingAs($player->user)->post('/play/finbank/savings/deposit', [
            'amount' => 100000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $startTime = CarbonImmutable::parse('2026-12-01 00:00:00', 'UTC');
        $savings->fresh()->update(['last_accrued_at' => $startTime]);

        // TC-011: 1 hari -> 100.000 * 0.03 / 365 = 8.2191780822 -> VRp8, remainder 0.2191780822.
        $day1 = $startTime->addDay();
        $accrual1 = app(AccrueSavingsInterestAction::class)->execute($savings->fresh(), $day1);
        $this->assertNotNull($accrual1);
        $this->assertSame(8, (int) $accrual1->interest_amount);
        $this->assertSame(100008, (int) $savings->fresh()->cached_balance);
        $this->assertSame('0.2191780822', (string) $savings->fresh()->fractional_interest_remainder);

        // TC-012: Jalankan ulang untuk cutoff yang sama -> tidak ada bunga ganda!
        $duplicate = app(AccrueAllSavingsInterestAction::class)->execute($day1);
        $this->assertSame(0, $duplicate['accounts_processed']);
        $this->assertSame(100008, (int) $savings->fresh()->cached_balance);
        $this->assertSame(1, InterestAccrual::query()->where('savings_account_id', $savings->id)->count());

        // TC-021: Catch-up 10 hari tertinggal pada saldo 100.008 @ 3%:
        // 100.008 * 0.03 * 10 / 365 = 82.1983561644 + 0.2191780822 = 82.4175342466 -> VRp82!
        $day11 = $day1->addDays(10);
        $catchup = app(AccrueAllSavingsInterestAction::class)->execute($day11);
        $this->assertSame(1, $catchup['accounts_processed']);
        $this->assertSame(82, $catchup['total_interest_posted']);
        $this->assertSame(100090, (int) $savings->fresh()->cached_balance);
        $this->assertSame('0.4175342466', (string) $savings->fresh()->fractional_interest_remainder);

        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc013_tc014_and_tc015_deposit_snapshot_lock_and_idempotent_maturity(): void
    {
        [, , $player] = $this->createFundedChild(150000);
        $openedAt = CarbonImmutable::parse('2026-12-01 07:00:00', 'UTC');

        // TC-013: Buka deposito 30 hari sebesar 100.000 (rate 5% p.a. -> proyeksi VRp411).
        $deposit = app(OpenDepositAction::class)->execute(
            actor: $player->user,
            player: $player,
            tenorDays: 30,
            amount: 100000,
            clientIdempotencyKey: (string) Str::uuid(),
            openedAt: $openedAt,
        );

        $wallet = app(ProvisionPlayerWalletAction::class)->execute($player);
        $this->assertSame(50000, (int) $wallet->fresh()->cached_balance);
        $this->assertSame(411, (int) $deposit->projected_interest);
        $this->assertSame('0.050000', (string) $deposit->annual_interest_rate);
        $this->assertSame('active', $deposit->status);

        // Ubah suku bunga produk deposit_30d menjadi 10% -> kontrak berjalan TIDAK boleh ikut berubah!
        FinancialProduct::query()->where('code', 'deposit_30d')->update(['annual_interest_rate' => '0.100000']);

        // TC-014: Sebelum jatuh tempo -> tidak dicairkan & endpoint tarik awal ditolak.
        $beforeMaturity = app(ProcessMatureDepositsAction::class)->execute($openedAt->addDays(15));
        $this->assertSame(0, $beforeMaturity['matured_count']);
        $this->assertSame('active', $deposit->fresh()->status);

        $this->actingAs($player->user)
            ->post("/play/finbank/deposits/{$deposit->id}/withdraw")
            ->assertSessionHas('error');

        $this->assertSame(50000, (int) $wallet->fresh()->cached_balance);

        // TC-015: Saat jatuh tempo -> pokok 100.000 + bunga snapshot 411 = 100.411 kembali ke Wallet.
        $matured = app(ProcessMatureDepositsAction::class)->execute($openedAt->addDays(30));
        $this->assertSame(1, $matured['matured_count']);
        $this->assertSame(411, $matured['total_interest_paid']);
        $this->assertSame(150411, (int) $wallet->fresh()->cached_balance);
        $this->assertSame('matured', $deposit->fresh()->status);
        $this->assertSame(411, (int) $deposit->fresh()->actual_interest);

        // Jalankan ulang job jatuh tempo -> idempotent, saldo tetap 150.411!
        $retry = app(ProcessMatureDepositsAction::class)->execute($openedAt->addDays(31));
        $this->assertSame(0, $retry['matured_count']);
        $this->assertSame(150411, (int) $wallet->fresh()->cached_balance);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $player->user_id,
            'type' => 'deposit_matured',
        ]);

        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_deposit_validation_and_cross_family_isolation_and_reconcile_drift_detection(): void
    {
        [, , $playerA] = $this->createFundedChild(100000, 'Keluarga A', 'anaka');
        [, , $playerB] = $this->createFundedChild(100000, 'Keluarga B', 'anakb');

        // Tenor tidak valid ditolak.
        $this->actingAs($playerA->user)
            ->post('/play/finbank/deposits', [
                'tenor_days' => 99,
                'amount' => 50000,
                'annual_interest_rate' => 0.99, // Manipulasi frontend harus diabaikan.
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertSessionHasErrors('tenor_days');

        // Nominal valid dengan upaya manipulasi suku bunga frontend -> tetap memakai snapshot produk 2% (tenor 7 hari).
        $this->actingAs($playerA->user)
            ->post('/play/finbank/deposits', [
                'tenor_days' => 7,
                'amount' => 50000,
                'annual_interest_rate' => 0.99,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        $depositA = Deposit::query()->where('player_id', $playerA->id)->firstOrFail();
        $this->assertSame('0.020000', (string) $depositA->annual_interest_rate);

        // Anak keluarga B tidak boleh menyentuh deposito anak keluarga A.
        $this->actingAs($playerB->user)
            ->post("/play/finbank/deposits/{$depositA->id}/withdraw")
            ->assertForbidden();

        // Drift pada savings cached_balance terdeteksi oleh reconcile.
        $savingsA = SavingsAccount::query()->where('player_id', $playerA->id)->firstOrFail();
        DB::table('savings_accounts')->where('id', $savingsA->id)->update(['cached_balance' => 999999]);
        $this->artisan('finance:reconcile')->assertFailed();
    }
}
