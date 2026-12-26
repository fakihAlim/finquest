<?php

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class AuditLogger
{
    /** @var array<int, string> */
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'pin', 'token', 'remember_token'];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function log(
        string $action,
        ?User $actor = null,
        ?int $familyId = null,
        ?Model $subject = null,
        array $metadata = [],
        ?string $ipAddress = null,
    ): AuditLog {
        $safeMetadata = Arr::except($metadata, self::REDACTED_KEYS);

        return AuditLog::query()->create([
            'family_id' => $familyId,
            'actor_user_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'metadata' => $safeMetadata === [] ? null : $safeMetadata,
            'ip_address' => $ipAddress,
            'created_at' => TimeHelper::nowUtc(),
        ]);
    }
}
