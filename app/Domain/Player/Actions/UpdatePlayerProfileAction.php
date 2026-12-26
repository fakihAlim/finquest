<?php

namespace App\Domain\Player\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UpdatePlayerProfileAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $child, PlayerProfile $player, string $displayName, string $avatarKey, ?string $ipAddress = null): PlayerProfile
    {
        return DB::transaction(function () use ($child, $player, $displayName, $avatarKey, $ipAddress): PlayerProfile {
            $player->update([
                'display_name' => trim($displayName),
                'avatar_key' => $avatarKey,
            ]);

            $child->update([
                'name' => trim($displayName),
            ]);

            $this->auditLogger->log(
                action: 'player.profile_updated',
                actor: $child,
                familyId: $player->family_id,
                subject: $player,
                metadata: ['display_name' => $player->display_name, 'avatar_key' => $player->avatar_key],
                ipAddress: $ipAddress,
            );

            return $player->refresh();
        });
    }
}
