<?php

namespace App\Domain\Family\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Models\Family;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateFamilyAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $actor, Family $family, string $name, string $timezone, ?string $ipAddress = null): Family
    {
        return DB::transaction(function () use ($actor, $family, $name, $timezone, $ipAddress): Family {
            $before = ['name' => $family->name, 'timezone' => $family->timezone];

            $family->update([
                'name' => trim($name),
                'timezone' => $timezone,
            ]);

            $this->auditLogger->log(
                action: 'family.updated',
                actor: $actor,
                familyId: $family->id,
                subject: $family,
                metadata: [
                    'before' => $before,
                    'after' => ['name' => $family->name, 'timezone' => $family->timezone],
                ],
                ipAddress: $ipAddress,
            );

            return $family->refresh();
        });
    }
}
