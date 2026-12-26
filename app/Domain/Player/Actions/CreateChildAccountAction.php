<?php

namespace App\Domain\Player\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Identity\Models\UserConsent;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateChildAccountAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ProvisionPlayerWalletAction $provisionPlayerWallet,
        private readonly ProvisionPlayerSavingsAction $provisionPlayerSavings,
    ) {}

    /**
     * @param  array{display_name: string, login_username: string, pin: string, avatar_key: string, date_of_birth?: string|null}  $data
     */
    public function execute(
        User $parent,
        Family $family,
        array $data,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): PlayerProfile {
        $username = Str::lower(trim($data['login_username']));

        $usernameTaken = PlayerProfile::query()
            ->where('family_id', $family->id)
            ->where('login_username', $username)
            ->exists();

        if ($usernameTaken) {
            throw ValidationException::withMessages([
                'login_username' => 'Username anak ini sudah digunakan di keluarga Anda.',
            ]);
        }

        return DB::transaction(function () use ($parent, $family, $data, $username, $ipAddress, $userAgent): PlayerProfile {
            $childUser = User::query()->create([
                'name' => trim($data['display_name']),
                'email' => null,
                'username' => $username,
                'password' => $data['pin'],
                'platform_role' => PlatformRole::User,
                'status' => AccountStatus::Active,
                'email_verified_at' => null,
            ]);

            FamilyMember::query()->create([
                'family_id' => $family->id,
                'user_id' => $childUser->id,
                'role' => FamilyMemberRole::Child->value,
                'status' => 'active',
                'joined_at' => TimeHelper::nowUtc(),
            ]);

            $player = PlayerProfile::query()->create([
                'family_id' => $family->id,
                'user_id' => $childUser->id,
                'login_username' => $username,
                'display_name' => trim($data['display_name']),
                'avatar_key' => $data['avatar_key'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'total_xp' => 0,
                'current_level' => 1,
                'status' => 'active',
            ]);

            $this->provisionPlayerWallet->execute($player);
            $this->provisionPlayerSavings->execute($player);

            UserConsent::query()->create([
                'family_id' => $family->id,
                'parent_user_id' => $parent->id,
                'child_user_id' => $childUser->id,
                'consent_type' => 'child_account_creation',
                'policy_version' => (string) config('finquest.privacy_policy_version', '1.0'),
                'accepted_at' => TimeHelper::nowUtc(),
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
            ]);

            $this->auditLogger->log(
                action: 'child.created',
                actor: $parent,
                familyId: $family->id,
                subject: $player,
                metadata: [
                    'login_username' => $player->login_username,
                    'display_name' => $player->display_name,
                    'avatar_key' => $player->avatar_key,
                ],
                ipAddress: $ipAddress,
            );

            return $player;
        });
    }
}
