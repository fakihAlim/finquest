<?php

namespace App\Domain\Allowance\Actions;

use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Allowance\Services\AllowanceScheduleCalculator;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\CurrencyHelper;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateAllowanceScheduleAction
{
    public function __construct(
        private readonly AllowanceScheduleCalculator $calculator,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{amount: int, frequency: string, weekday?: int|null, day_of_month?: int|null, description?: string|null, starts_at: string, ends_at?: string|null}  $data
     */
    public function execute(
        User $parent,
        PlayerProfile $player,
        array $data,
        ?string $ipAddress = null,
    ): AllowanceSchedule {
        $player->loadMissing('family');
        $settings = $this->familySettings->execute($player->family);
        $amount = (int) $data['amount'];

        if ($amount <= 0 || $amount > $settings->max_scheduled_allowance) {
            $maxLabel = CurrencyHelper::formatVrp($settings->max_scheduled_allowance);
            throw ValidationException::withMessages([
                'amount' => "Nominal jadwal harus antara 1 sampai {$maxLabel}.",
            ]);
        }

        $timezone = $player->family->timezone;
        $startsAtLocal = CarbonImmutable::parse($data['starts_at'], $timezone)->startOfDay();
        $endsAt = ! empty($data['ends_at']) ? CarbonImmutable::parse($data['ends_at'], $timezone)->format('Y-m-d') : null;

        $weekday = $data['frequency'] === 'weekly'
            ? (int) ($data['weekday'] ?? $startsAtLocal->dayOfWeekIso)
            : null;
        $dayOfMonth = $data['frequency'] === 'monthly'
            ? (int) ($data['day_of_month'] ?? $startsAtLocal->day)
            : null;

        $nextRunUtc = $this->calculator->computeFirstRunUtc(
            frequency: $data['frequency'],
            startsAtLocal: $startsAtLocal,
            timezone: $timezone,
            weekday: $weekday,
            dayOfMonth: $dayOfMonth,
        );

        return DB::transaction(function () use ($parent, $player, $data, $amount, $weekday, $dayOfMonth, $startsAtLocal, $endsAt, $nextRunUtc, $ipAddress): AllowanceSchedule {
            $schedule = AllowanceSchedule::query()->create([
                'family_id' => $player->family_id,
                'player_id' => $player->id,
                'amount' => $amount,
                'frequency' => $data['frequency'],
                'weekday' => $weekday,
                'day_of_month' => $dayOfMonth,
                'description' => isset($data['description']) ? trim((string) $data['description']) : null,
                'starts_at' => $startsAtLocal->format('Y-m-d'),
                'ends_at' => $endsAt,
                'next_run_at' => $nextRunUtc,
                'status' => 'active',
                'created_by' => $parent->id,
            ]);

            $this->auditLogger->log(
                action: 'allowance_schedule.created',
                actor: $parent,
                familyId: $player->family_id,
                subject: $schedule,
                metadata: [
                    'player_id' => $player->id,
                    'amount' => $amount,
                    'frequency' => $schedule->frequency,
                    'starts_at' => $schedule->starts_at->format('Y-m-d'),
                ],
                ipAddress: $ipAddress,
            );

            return $schedule;
        });
    }
}
