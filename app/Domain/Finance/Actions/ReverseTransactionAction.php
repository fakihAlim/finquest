<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Exceptions\TransactionAlreadyReversedException;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Models\TransactionReversal;
use App\Domain\Finance\Services\LedgerService;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReverseTransactionAction
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        User $actor,
        FinancialTransaction $original,
        string $reason,
        ?string $ipAddress = null,
    ): TransactionReversal {
        return DB::transaction(function () use ($actor, $original, $reason, $ipAddress): TransactionReversal {
            $lockedOriginal = FinancialTransaction::query()
                ->with('entries')
                ->where('id', $original->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOriginal->isReversed() || $lockedOriginal->reversal()->exists()) {
                throw new TransactionAlreadyReversedException('Transaksi ini sudah pernah dibatalkan (reversal).');
            }

            if ($lockedOriginal->transaction_type === 'reversal') {
                throw new TransactionAlreadyReversedException('Transaksi reversal tidak dapat dibalik ulang.');
            }

            $inverseLines = $lockedOriginal->entries->map(
                fn ($entry) => new JournalLine(
                    financialAccountId: $entry->financial_account_id,
                    entryType: $entry->entry_type === 'debit' ? 'credit' : 'debit',
                    amount: (int) $entry->amount,
                )
            )->all();

            $result = $this->ledgerService->post(
                familyId: $lockedOriginal->family_id,
                transactionType: 'reversal',
                description: "Reversal {$lockedOriginal->transaction_number}: ".Str::limit(trim($reason), 180, ''),
                idempotencyKey: "reversal:{$lockedOriginal->id}",
                lines: $inverseLines,
                createdBy: $actor->id,
                sourceType: FinancialTransaction::class,
                sourceId: $lockedOriginal->id,
            );

            $lockedOriginal->update(['status' => 'reversed']);

            AllowancePayment::query()
                ->where('financial_transaction_id', $lockedOriginal->id)
                ->where('status', 'paid')
                ->get()
                ->each(fn (AllowancePayment $payment) => $payment->update(['status' => 'reversed']));

            $reversal = TransactionReversal::query()->create([
                'family_id' => $lockedOriginal->family_id,
                'original_transaction_id' => $lockedOriginal->id,
                'reversal_transaction_id' => $result->transaction->id,
                'reason' => Str::limit(trim($reason), 255, ''),
                'created_by' => $actor->id,
                'created_at' => TimeHelper::nowUtc(),
            ]);

            $this->auditLogger->log(
                action: 'transaction.reversed',
                actor: $actor,
                familyId: $lockedOriginal->family_id,
                subject: $lockedOriginal,
                metadata: [
                    'original_number' => $lockedOriginal->transaction_number,
                    'reversal_number' => $result->transaction->transaction_number,
                    'reason' => $reversal->reason,
                ],
                ipAddress: $ipAddress,
            );

            return $reversal;
        });
    }
}
