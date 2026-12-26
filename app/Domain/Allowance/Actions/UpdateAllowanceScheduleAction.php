<?php

namespace App\Domain\Allowance\Actions;

use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Models\User;
use App\Support\CurrencyHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateAllowanceScheduleAction
{
    public function __construct(
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{amount: int, description?: string|null, ends_at?: string|null, status: string}  $data
     */
    public function execute(
        User $parent,
        AllowanceSchedule $schedule,
        array $data,
        ?string $ipAddress = null,
    ): AllowanceSchedule {
        $schedule->loadMissing('family');
        $settings = $this->familySettings->execute($schedule->family);
        $amount = (int) $data['amount'];

        if ($amount <= 0 || $amount > $settings->max_scheduled_allowance) {
            $maxLabel = CurrencyHelper::formatVrp($settings->max_scheduled_allowance);
            throw ValidationException::withMessages([
                'amount' => "Nominal jadwal harus antara 1 sampai {$maxLabel}.",
            ]);
        }

        // Perubahan jadwal hanya berlaku untuk pembayaran berikutnya; transaksi lama tidak disentuh.
        return DB::transaction(function () use ($parent, $schedule, $data, $amount, $ipAddress): AllowanceSchedule {
            $schedule->update([
                'amount' => $amount,
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'ends_at' => ! empty($data['ends_at']) ? $data['ends_at'] : null,
                'status' => $data['status'],
            ]);

            $this->auditLogger->log(
                action: 'allowance_schedule.updated',
                actor: $parent,
                familyId: $schedule->family_id,
                subject: $schedule,
                metadata: [
                    'amount' => $amount,
                    'status' => $schedule->status,
                    'ends_at' => $schedule->ends_at?->format('Y-m-d'),
                ],
                ipAddress: $ipAddress,
            );

            return $schedule->refresh();
        });
    }
}
