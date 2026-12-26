<?php

namespace App\Domain\Allowance\Actions;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Allowance\Services\AllowanceScheduleCalculator;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Notification\Models\AppNotification;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ProcessDueAllowanceSchedulesAction
{
    private const MAX_CATCHUP_PERIODS = 60;

    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly AllowanceScheduleCalculator $calculator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{processed_count: int, skipped_duplicates: int, completed_schedules: int}
     */
    public function execute(?CarbonInterface $asOf = null): array
    {
        $cutoffUtc = $asOf
            ? CarbonImmutable::instance($asOf)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        $dueIds = AllowanceSchedule::query()
            ->where('status', 'active')
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', $cutoffUtc)
            ->orderBy('id')
            ->pluck('id');

        $processed = 0;
        $skippedDuplicates = 0;
        $completedSchedules = 0;

        foreach ($dueIds as $scheduleId) {
            $iterations = 0;

            while ($iterations < self::MAX_CATCHUP_PERIODS) {
                $iterations++;

                $outcome = $this->processSinglePeriod((int) $scheduleId, $cutoffUtc);

                if ($outcome === 'done') {
                    break;
                }

                if ($outcome === 'completed') {
                    $completedSchedules++;
                    break;
                }

                if ($outcome === 'paid') {
                    $processed++;
                } elseif ($outcome === 'duplicate') {
                    $skippedDuplicates++;
                }
            }
        }

        return [
            'processed_count' => $processed,
            'skipped_duplicates' => $skippedDuplicates,
            'completed_schedules' => $completedSchedules,
        ];
    }

    private function processSinglePeriod(int $scheduleId, CarbonImmutable $cutoffUtc): string
    {
        return DB::transaction(function () use ($scheduleId, $cutoffUtc): string {
            $schedule = AllowanceSchedule::query()
                ->with(['family', 'player'])
                ->where('id', $scheduleId)
                ->lockForUpdate()
                ->first();

            if (
                $schedule === null
                || $schedule->status !== 'active'
                || $schedule->next_run_at === null
                || $schedule->next_run_at->gt($cutoffUtc)
            ) {
                return 'done';
            }

            if ($schedule->family === null || ! $schedule->family->isActive() || $schedule->player === null || ! $schedule->player->isActive()) {
                return 'done';
            }

            $timezone = $schedule->family->timezone;
            $scheduledLocal = CarbonImmutable::instance($schedule->next_run_at)->setTimezone($timezone);
            $scheduledDateStr = $scheduledLocal->format('Y-m-d');

            if ($schedule->ends_at !== null && $scheduledDateStr > $schedule->ends_at->format('Y-m-d')) {
                $schedule->update([
                    'status' => 'completed',
                    'next_run_at' => null,
                ]);

                return 'completed';
            }

            $treasury = $this->systemAccounts->treasury();
            $wallet = $this->provisionWallet->execute($schedule->player);
            $idempotencyKey = "allowance:schedule:{$schedule->id}:{$scheduledDateStr}";
            $description = $schedule->description
                ? "Uang saku terjadwal ({$scheduledDateStr}): {$schedule->description}"
                : "Uang saku terjadwal ({$scheduledDateStr}) untuk {$schedule->player->display_name}";

            $result = $this->ledgerService->post(
                familyId: $schedule->family_id,
                transactionType: 'allowance_scheduled',
                description: $description,
                idempotencyKey: $idempotencyKey,
                lines: [
                    new JournalLine($treasury->id, 'debit', (int) $schedule->amount),
                    new JournalLine($wallet->financial_account_id, 'credit', (int) $schedule->amount),
                ],
                createdBy: $schedule->created_by,
                sourceType: AllowanceSchedule::class,
                sourceId: $schedule->id,
                occurredAt: $cutoffUtc,
            );

            $outcome = 'duplicate';

            if (! $result->wasDuplicate) {
                try {
                    AllowancePayment::query()->create([
                        'family_id' => $schedule->family_id,
                        'allowance_schedule_id' => $schedule->id,
                        'player_id' => $schedule->player_id,
                        'financial_transaction_id' => $result->transaction->id,
                        'scheduled_for' => $scheduledDateStr,
                        'amount' => (int) $schedule->amount,
                        'status' => 'paid',
                        'created_at' => TimeHelper::nowUtc(),
                    ]);

                    $amountLabel = CurrencyHelper::formatVrp((int) $schedule->amount);
                    AppNotification::query()->create([
                        'family_id' => $schedule->family_id,
                        'user_id' => $schedule->player->user_id,
                        'type' => 'allowance_received',
                        'title' => 'Uang Saku Terjadwal Masuk',
                        'body' => "Uang saku terjadwal sebesar {$amountLabel} untuk periode {$scheduledDateStr} sudah masuk ke dompetmu.",
                        'data' => [
                            'transaction_id' => $result->transaction->id,
                            'schedule_id' => $schedule->id,
                            'scheduled_for' => $scheduledDateStr,
                            'amount' => (int) $schedule->amount,
                        ],
                    ]);

                    $this->auditLogger->log(
                        action: 'allowance.scheduled_paid',
                        actor: null,
                        familyId: $schedule->family_id,
                        subject: $result->transaction,
                        metadata: [
                            'schedule_id' => $schedule->id,
                            'player_id' => $schedule->player_id,
                            'scheduled_for' => $scheduledDateStr,
                            'amount' => (int) $schedule->amount,
                        ],
                    );

                    $outcome = 'paid';
                } catch (UniqueConstraintViolationException) {
                    $outcome = 'duplicate';
                }
            }

            $nextRunUtc = $this->calculator->computeNextRunUtc(
                frequency: $schedule->frequency,
                currentScheduledLocalDate: $scheduledLocal,
                timezone: $timezone,
                weekday: $schedule->weekday,
                dayOfMonth: $schedule->day_of_month,
            );

            $nextLocalDateStr = $nextRunUtc->setTimezone($timezone)->format('Y-m-d');
            if ($schedule->ends_at !== null && $nextLocalDateStr > $schedule->ends_at->format('Y-m-d')) {
                $schedule->update([
                    'status' => 'completed',
                    'next_run_at' => null,
                ]);
            } else {
                $schedule->update([
                    'next_run_at' => $nextRunUtc,
                ]);
            }

            return $outcome;
        }, 3);
    }
}
