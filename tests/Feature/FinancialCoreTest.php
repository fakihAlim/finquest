<?php

namespace Tests\Feature;

use App\Domain\Allowance\Actions\CreateAllowanceScheduleAction;
use App\Domain\Allowance\Actions\ProcessDueAllowanceSchedulesAction;
use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Actions\ReverseTransactionAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Exceptions\ImmutableLedgerException;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Exceptions\TransactionAlreadyReversedException;
use App\Domain\Finance\Exceptions\UnbalancedJournalException;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Finance\Models\Wallet;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Player\Actions\CreateChildAccountAction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FinancialCoreTest extends TestCase
{
    use RefreshDatabase;

    private function createFamilyWithChild(string $familyName = 'Keluarga Fin', string $username = 'raka'): array
    {
        $parent = User::factory()->create();
        $family = app(CreateFamilyAction::class)->execute($parent, $familyName);
        $player = app(CreateChildAccountAction::class)->execute($parent, $family, [
            'display_name' => 'Raka',
            'login_username' => $username,
            'pin' => '4829',
            'avatar_key' => 'penjelajah_1',
        ]);

        return [$parent, $family, $player];
    }

    public function test_tc005_manual_allowance_posts_balanced_double_entry_ledger_and_updates_wallet(): void
    {
        [$parent, $family, $player] = $this->createFamilyWithChild();
        $key = (string) Str::uuid();

        $this->actingAs($parent)
            ->post("/parent/players/{$player->id}/allowance", [
                'amount' => 50000,
                'description' => 'Uang saku minggu pertama',
                'idempotency_key' => $key,
            ])
            ->assertRedirect();

        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();
        $this->assertSame(50000, (int) $wallet->cached_balance);

        $tx = FinancialTransaction::query()->where('family_id', $family->id)->firstOrFail();
        $this->assertSame('allowance_manual', $tx->transaction_type);
        $this->assertSame('posted', $tx->status);

        $debitSum = (int) $tx->entries()->where('entry_type', 'debit')->sum('amount');
        $creditSum = (int) $tx->entries()->where('entry_type', 'credit')->sum('amount');
        $this->assertSame(50000, $debitSum);
        $this->assertSame(50000, $creditSum);

        $this->assertDatabaseHas('allowance_payments', [
            'family_id' => $family->id,
            'player_id' => $player->id,
            'financial_transaction_id' => $tx->id,
            'amount' => 50000,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $player->user_id,
            'type' => 'allowance_received',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'family_id' => $family->id,
            'action' => 'allowance.granted',
        ]);

        $this->actingAs($player->user)->get('/play/finbank/wallet')->assertOk();
        $this->actingAs($parent)->get('/parent/allowances')->assertOk();
        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc006_duplicate_manual_allowance_request_is_idempotent(): void
    {
        [$parent, $family, $player] = $this->createFamilyWithChild();
        $sameKey = (string) Str::uuid();

        $this->actingAs($parent)->post("/parent/players/{$player->id}/allowance", [
            'amount' => 30000,
            'description' => 'Sekali saja',
            'idempotency_key' => $sameKey,
        ])->assertRedirect();

        $this->actingAs($parent)->post("/parent/players/{$player->id}/allowance", [
            'amount' => 30000,
            'description' => 'Retry request',
            'idempotency_key' => $sameKey,
        ])->assertRedirect();

        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();
        $this->assertSame(30000, (int) $wallet->cached_balance);
        $this->assertSame(1, FinancialTransaction::query()->where('family_id', $family->id)->count());
        $this->assertSame(1, AllowancePayment::query()->where('family_id', $family->id)->count());
    }

    public function test_tc007_and_tc008_scheduled_allowance_pays_once_per_period_and_edit_preserves_history(): void
    {
        [$parent, $family, $player] = $this->createFamilyWithChild();

        $schedule = app(CreateAllowanceScheduleAction::class)->execute($parent, $player, [
            'amount' => 25000,
            'frequency' => 'weekly',
            'weekday' => 1,
            'description' => 'Rutin Senin',
            'starts_at' => '2026-12-28',
        ]);

        // Belum jatuh tempo pada 27 Des 2026.
        $before = app(ProcessDueAllowanceSchedulesAction::class)->execute(
            CarbonImmutable::parse('2026-12-27 12:00:00', 'Asia/Jakarta'),
        );
        $this->assertSame(0, $before['processed_count']);

        // Jatuh tempo pada 28 Des 2026 07:05 WIB.
        $first = app(ProcessDueAllowanceSchedulesAction::class)->execute(
            CarbonImmutable::parse('2026-12-28 07:05:00', 'Asia/Jakarta'),
        );
        $this->assertSame(1, $first['processed_count']);

        // Dijalankan ulang di periode yang sama: tetap 1 kali bayar!
        $retry = app(ProcessDueAllowanceSchedulesAction::class)->execute(
            CarbonImmutable::parse('2026-12-28 09:00:00', 'Asia/Jakarta'),
        );
        $this->assertSame(0, $retry['processed_count']);

        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();
        $this->assertSame(25000, (int) $wallet->cached_balance);
        $this->assertSame(1, AllowancePayment::query()->where('allowance_schedule_id', $schedule->id)->count());

        // Ubah nominal jadwal untuk periode berikutnya: transaksi lama harus tetap 25.000.
        $this->actingAs($parent)->patch("/parent/allowance-schedules/{$schedule->id}", [
            'amount' => 40000,
            'description' => 'Naik nominal',
            'status' => 'active',
        ])->assertRedirect();

        $paymentOld = AllowancePayment::query()->where('allowance_schedule_id', $schedule->id)->firstOrFail();
        $this->assertSame(25000, (int) $paymentOld->amount);

        // Periode minggu berikutnya (4 Jan 2027) memakai nominal baru 40.000.
        $second = app(ProcessDueAllowanceSchedulesAction::class)->execute(
            CarbonImmutable::parse('2027-01-04 07:10:00', 'Asia/Jakarta'),
        );
        $this->assertSame(1, $second['processed_count']);
        $this->assertSame(65000, (int) $wallet->fresh()->cached_balance);
        $this->assertSame(2, AllowancePayment::query()->where('allowance_schedule_id', $schedule->id)->count());
        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc020_ledger_prevents_unbalanced_journal_negative_balance_and_enforces_db_check(): void
    {
        [, $family, $player] = $this->createFamilyWithChild();
        $treasury = app(ProvisionSystemAccountsAction::class)->treasury();
        $wallet = app(ProvisionPlayerWalletAction::class)->execute($player);
        $ledger = app(LedgerService::class);

        // 1. Jurnal tidak seimbang wajib ditolak.
        try {
            $ledger->post(
                familyId: $family->id,
                transactionType: 'test_unbalanced',
                description: 'Tidak seimbang',
                idempotencyKey: 'unbal-1',
                lines: [
                    new JournalLine($treasury->id, 'debit', 10000),
                    new JournalLine($wallet->financial_account_id, 'credit', 9000),
                ],
            );
            $this->fail('UnbalancedJournalException harus dilempar.');
        } catch (UnbalancedJournalException) {
            $this->assertSame(0, FinancialTransaction::query()->count());
        }

        // 2. Debit melebihi saldo dompet (0 VRp) wajib ditolak agar saldo tidak negatif.
        try {
            $ledger->post(
                familyId: $family->id,
                transactionType: 'test_overdraw',
                description: 'Tarik berlebih',
                idempotencyKey: 'over-1',
                lines: [
                    new JournalLine($wallet->financial_account_id, 'debit', 5000),
                    new JournalLine($treasury->id, 'credit', 5000),
                ],
            );
            $this->fail('InsufficientBalanceException harus dilempar.');
        } catch (InsufficientBalanceException) {
            $this->assertSame(0, (int) $wallet->fresh()->cached_balance);
        }

        // 3. Check constraint MySQL 8 menolak cached_balance negatif bahkan lewat SQL mentah.
        if (DB::getDriverName() === 'mysql') {
            $this->expectException(QueryException::class);
            DB::table('wallets')->where('id', $wallet->id)->update(['cached_balance' => -100]);
        }
    }

    public function test_tc022_reversal_balances_ledger_without_deleting_original_and_blocks_tampering(): void
    {
        [$parent, , $player] = $this->createFamilyWithChild();
        $this->actingAs($parent)->post("/parent/players/{$player->id}/allowance", [
            'amount' => 40000,
            'description' => 'Salah kirim nominal',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $original = FinancialTransaction::query()->firstOrFail();
        $wallet = Wallet::query()->where('player_id', $player->id)->firstOrFail();
        $this->assertSame(40000, (int) $wallet->cached_balance);

        // Tidak boleh hapus / ubah deskripsi transaksi asli atau journal entry.
        try {
            $original->delete();
            $this->fail('Harus melempar ImmutableLedgerException saat delete.');
        } catch (ImmutableLedgerException) {
            $this->assertDatabaseHas('financial_transactions', ['id' => $original->id]);
        }

        try {
            $entry = JournalEntry::query()->firstOrFail();
            $entry->amount = 1;
            $entry->save();
            $this->fail('Harus melempar ImmutableLedgerException saat edit jurnal.');
        } catch (ImmutableLedgerException) {
            $this->assertSame(40000, (int) JournalEntry::query()->firstOrFail()->amount);
        }

        // Lakukan reversal via endpoint orang tua.
        $this->actingAs($parent)->post("/parent/transactions/{$original->id}/reverse", [
            'reason' => 'Nominal seharusnya 20000',
        ])->assertRedirect();

        $this->assertSame(0, (int) $wallet->fresh()->cached_balance);
        $this->assertSame('reversed', $original->fresh()->status);
        $this->assertDatabaseHas('transaction_reversals', ['original_transaction_id' => $original->id]);
        $this->assertDatabaseHas('allowance_payments', ['financial_transaction_id' => $original->id, 'status' => 'reversed']);
        $this->assertSame(2, FinancialTransaction::query()->count());

        // Double reversal wajib ditolak.
        try {
            app(ReverseTransactionAction::class)->execute($parent, $original->fresh(), 'Balik lagi');
            $this->fail('TransactionAlreadyReversedException harus dilempar.');
        } catch (TransactionAlreadyReversedException) {
            $this->assertSame(2, FinancialTransaction::query()->count());
        }

        $this->artisan('finance:reconcile')->assertSuccessful();
    }

    public function test_tc023_frontend_tampering_and_cross_family_finance_requests_are_rejected(): void
    {
        [$parentA, $familyA, $playerA] = $this->createFamilyWithChild('Keluarga A', 'anaka');
        [$parentB, , $playerB] = $this->createFamilyWithChild('Keluarga B', 'anakb');

        // Nominal negatif, nol, dan desimal ditolak backend.
        $this->actingAs($parentA)->post("/parent/players/{$playerA->id}/allowance", [
            'amount' => -10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');

        $this->actingAs($parentA)->post("/parent/players/{$playerA->id}/allowance", [
            'amount' => 5000.5,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasErrors('amount');

        // Anak tidak boleh memberi uang saku kepada dirinya sendiri.
        $this->actingAs($playerA->user)->post("/parent/players/{$playerA->id}/allowance", [
            'amount' => 999999,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertForbidden();

        // Parent A tidak boleh memberi uang saku atau menyusun jadwal untuk anak keluarga B.
        $this->actingAs($parentA)->post("/parent/players/{$playerB->id}/allowance", [
            'amount' => 10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertForbidden();

        $this->actingAs($parentA)->post('/parent/allowance-schedules', [
            'player_id' => $playerB->id,
            'amount' => 10000,
            'frequency' => 'weekly',
            'weekday' => 1,
            'starts_at' => '2026-12-28',
        ])->assertNotFound();

        // Transaksi keluarga B tidak boleh di-reverse oleh Parent A.
        $this->actingAs($parentB)->post("/parent/players/{$playerB->id}/allowance", [
            'amount' => 10000,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        $txB = FinancialTransaction::query()->where('family_id', $playerB->family_id)->firstOrFail();
        $this->actingAs($parentA)->post("/parent/transactions/{$txB->id}/reverse", [
            'reason' => 'Coba bajak keluarga B',
        ])->assertForbidden();

        // Deteksi drift saat reconcile.
        $walletA = Wallet::query()->where('family_id', $familyA->id)->firstOrFail();
        DB::table('wallets')->where('id', $walletA->id)->update(['cached_balance' => 7777]);
        $this->artisan('finance:reconcile')->assertFailed();
    }
}
