<?php

namespace App\Domain\Finance\Services;

use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Data\LedgerPostResult;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Exceptions\UnbalancedJournalException;
use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;
use App\Support\TimeHelper;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LedgerService
{
    public function __construct(
        private readonly AccountBalanceCalculator $balanceCalculator,
    ) {}

    /**
     * @param  array<int, JournalLine>  $lines
     */
    public function post(
        int $familyId,
        string $transactionType,
        string $description,
        string $idempotencyKey,
        array $lines,
        ?int $createdBy = null,
        ?string $sourceType = null,
        ?int $sourceId = null,
        ?CarbonInterface $occurredAt = null,
    ): LedgerPostResult {
        $this->validateLines($lines);

        $normalizedKey = trim($idempotencyKey);
        if ($normalizedKey === '') {
            throw new InvalidArgumentException('Idempotency key wajib diisi untuk transaksi ledger.');
        }

        $occurredAtUtc = $occurredAt
            ? $occurredAt->copy()->setTimezone('UTC')
            : TimeHelper::nowUtc();

        try {
            return DB::transaction(function () use (
                $familyId,
                $transactionType,
                $description,
                $normalizedKey,
                $lines,
                $createdBy,
                $sourceType,
                $sourceId,
                $occurredAtUtc,
            ): LedgerPostResult {
                $existing = FinancialTransaction::query()
                    ->where('idempotency_key', $normalizedKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing !== null) {
                    return new LedgerPostResult($existing, true);
                }

                // Kunci semua akun dalam urutan ID menaik untuk mencegah deadlock.
                $accountIds = array_values(array_unique(array_map(
                    fn (JournalLine $line) => $line->financialAccountId,
                    $lines,
                )));
                sort($accountIds);

                $accounts = FinancialAccount::query()
                    ->whereIn('id', $accountIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($accounts->count() !== count($accountIds)) {
                    throw new InvalidArgumentException('Satu atau lebih akun ledger tidak ditemukan.');
                }

                foreach ($accounts as $account) {
                    if ($account->family_id !== null && $account->family_id !== $familyId) {
                        throw new InvalidArgumentException('Transaksi tidak boleh menyentuh akun milik keluarga lain.');
                    }
                }

                $wallets = Wallet::query()
                    ->whereIn('financial_account_id', $accountIds)
                    ->orderBy('financial_account_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('financial_account_id');

                $savingsAccounts = SavingsAccount::query()
                    ->whereIn('financial_account_id', $accountIds)
                    ->orderBy('financial_account_id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('financial_account_id');

                // Hitung delta saldo per akun dan pastikan saldo liability anak tidak negatif.
                $deltas = [];
                foreach ($lines as $line) {
                    $account = $accounts[$line->financialAccountId];
                    $sign = $account->isCreditNormal()
                        ? ($line->entryType === 'credit' ? 1 : -1)
                        : ($line->entryType === 'debit' ? 1 : -1);
                    $deltas[$line->financialAccountId] = ($deltas[$line->financialAccountId] ?? 0) + ($sign * $line->amount);
                }

                foreach ($accounts as $accountId => $account) {
                    if ($account->account_type !== 'liability') {
                        continue;
                    }

                    $currentBalance = $this->balanceCalculator->balance($account, forUpdate: true);
                    $projected = $currentBalance + ($deltas[$accountId] ?? 0);

                    if ($projected < 0) {
                        $label = match (true) {
                            $savingsAccounts->has($accountId) => 'Saldo tabungan',
                            $wallets->has($accountId) => 'Saldo dompet',
                            default => 'Saldo akun',
                        };
                        throw new InsufficientBalanceException("{$label} tidak mencukupi untuk transaksi ini.");
                    }
                }

                $transaction = FinancialTransaction::query()->create([
                    'family_id' => $familyId,
                    'transaction_number' => $this->generateTransactionNumber($occurredAtUtc),
                    'transaction_type' => $transactionType,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'description' => Str::limit(trim($description), 255, ''),
                    'status' => 'posted',
                    'idempotency_key' => $normalizedKey,
                    'created_by' => $createdBy,
                    'occurred_at' => $occurredAtUtc,
                ]);

                $now = TimeHelper::nowUtc();
                foreach ($lines as $line) {
                    JournalEntry::query()->create([
                        'financial_transaction_id' => $transaction->id,
                        'financial_account_id' => $line->financialAccountId,
                        'entry_type' => $line->entryType,
                        'amount' => $line->amount,
                        'created_at' => $now,
                    ]);
                }

                foreach ($wallets as $accountId => $wallet) {
                    $newBalance = $this->balanceCalculator->balance($accounts[$accountId], forUpdate: true);
                    $wallet->update(['cached_balance' => $newBalance]);
                }

                foreach ($savingsAccounts as $accountId => $savings) {
                    $newBalance = $this->balanceCalculator->balance($accounts[$accountId], forUpdate: true);
                    $savings->update(['cached_balance' => $newBalance]);
                }

                return new LedgerPostResult($transaction->load('entries'), false);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            // Penanganan race condition bila dua request paralel membawa idempotency_key sama.
            $existing = FinancialTransaction::query()
                ->where('idempotency_key', $normalizedKey)
                ->firstOrFail();

            return new LedgerPostResult($existing, true);
        }
    }

    /**
     * @param  array<int, JournalLine>  $lines
     */
    private function validateLines(array $lines): void
    {
        if (count($lines) < 2) {
            throw new UnbalancedJournalException('Transaksi double-entry minimal membutuhkan dua baris jurnal.');
        }

        $totalDebit = '0';
        $totalCredit = '0';

        foreach ($lines as $line) {
            if (! in_array($line->entryType, ['debit', 'credit'], true)) {
                throw new InvalidArgumentException("Tipe entri jurnal tidak valid: {$line->entryType}");
            }

            if ($line->amount <= 0) {
                throw new InvalidArgumentException('Nominal baris jurnal harus berupa bilangan bulat positif.');
            }

            if ($line->entryType === 'debit') {
                $totalDebit = bcadd($totalDebit, (string) $line->amount, 0);
            } else {
                $totalCredit = bcadd($totalCredit, (string) $line->amount, 0);
            }
        }

        if (bccomp($totalDebit, $totalCredit, 0) !== 0) {
            throw new UnbalancedJournalException("Jurnal tidak seimbang: debit={$totalDebit}, kredit={$totalCredit}.");
        }
    }

    private function generateTransactionNumber(CarbonInterface $occurredAtUtc): string
    {
        return sprintf(
            'TXN-%s-%s',
            $occurredAtUtc->format('Ymd'),
            Str::upper(Str::random(10)),
        );
    }
}
