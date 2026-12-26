<?php

namespace App\Domain\Family\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Notification\Services\FamilyNotifier;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JoinFamilyByCodeAction
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly AuditLogger $auditLogger,
        private readonly FamilyNotifier $familyNotifier,
    ) {}

    public function execute(User $parent, string $rawCode, ?string $ipAddress = null): Family
    {
        $code = Str::upper(trim($rawCode));

        $targetFamily = Family::query()
            ->where('family_code', $code)
            ->where('status', 'active')
            ->first();

        if ($targetFamily === null) {
            throw ValidationException::withMessages([
                'family_code' => 'Kode keluarga tidak ditemukan atau sudah tidak aktif.',
            ]);
        }

        return DB::transaction(function () use ($parent, $targetFamily, $ipAddress): Family {
            $currentMembership = $this->familyContext->activeMembership($parent);

            if ($currentMembership !== null && $currentMembership->family_id === $targetFamily->id) {
                throw ValidationException::withMessages([
                    'family_code' => 'Akun Anda sudah tergabung di keluarga ini.',
                ]);
            }

            if ($currentMembership !== null) {
                $hasChildren = PlayerProfile::query()
                    ->where('family_id', $currentMembership->family_id)
                    ->exists();

                if ($hasChildren) {
                    throw ValidationException::withMessages([
                        'family_code' => 'Tidak dapat berpindah keluarga karena Family World Anda saat ini sudah memiliki akun anak.',
                    ]);
                }

                $currentMembership->update(['status' => 'inactive']);
            }

            $existingTarget = FamilyMember::query()
                ->where('family_id', $targetFamily->id)
                ->where('user_id', $parent->id)
                ->first();

            if ($existingTarget !== null) {
                $existingTarget->update([
                    'role' => FamilyMemberRole::Parent->value,
                    'status' => 'active',
                    'joined_at' => TimeHelper::nowUtc(),
                ]);
            } else {
                FamilyMember::query()->create([
                    'family_id' => $targetFamily->id,
                    'user_id' => $parent->id,
                    'role' => FamilyMemberRole::Parent->value,
                    'status' => 'active',
                    'joined_at' => TimeHelper::nowUtc(),
                ]);
            }

            $this->familyNotifier->notifyParents(
                familyId: $targetFamily->id,
                type: 'parent_joined_family',
                title: 'Orang Tua / Wali Bergabung',
                body: "{$parent->name} ({$parent->email}) telah bergabung ke {$targetFamily->name} menggunakan Kode Keluarga.",
                data: ['joined_user_id' => $parent->id],
            );

            $this->auditLogger->log(
                action: 'parent.joined_family',
                actor: $parent,
                familyId: $targetFamily->id,
                subject: $targetFamily,
                metadata: [
                    'family_code' => $targetFamily->family_code,
                    'email' => $parent->email,
                ],
                ipAddress: $ipAddress,
            );

            return $targetFamily;
        });
    }
}
