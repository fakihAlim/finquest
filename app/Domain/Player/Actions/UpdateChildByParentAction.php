<?php

namespace App\Domain\Player\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdateChildByParentAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{display_name: string, avatar_key: string, status: string, pin?: string|null}  $data
     */
    public function execute(User $parent, PlayerProfile $player, array $data, ?string $ipAddress = null): PlayerProfile
    {
        return DB::transaction(function () use ($parent, $player, $data, $ipAddress): PlayerProfile {
            $statusChanged = $player->status !== $data['status'];
            $pinReset = ! empty($data['pin']);

            $player->update([
                'display_name' => trim($data['display_name']),
                'avatar_key' => $data['avatar_key'],
                'status' => $data['status'],
            ]);

            $userUpdates = ['name' => trim($data['display_name'])];
            if ($statusChanged) {
                $userUpdates['status'] = $data['status'] === 'active'
                    ? AccountStatus::Active
                    : AccountStatus::Inactive;
            }
            if ($pinReset) {
                $userUpdates['password'] = $data['pin'];
            }

            $player->user->updateOrFail($userUpdates);

            if ($statusChanged) {
                FamilyMember::query()
                    ->where('family_id', $player->family_id)
                    ->where('user_id', $player->user_id)
                    ->update(['status' => $data['status']]);
            }

            $this->auditLogger->log(
                action: $statusChanged ? 'child.status_changed' : ($pinReset ? 'child.pin_reset' : 'child.updated'),
                actor: $parent,
                familyId: $player->family_id,
                subject: $player,
                metadata: [
                    'display_name' => $player->display_name,
                    'status' => $player->status,
                    'pin_reset' => $pinReset,
                ],
                ipAddress: $ipAddress,
            );

            return $player->refresh();
        });
    }
}
