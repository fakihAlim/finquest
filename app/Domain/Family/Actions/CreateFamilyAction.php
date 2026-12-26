<?php

namespace App\Domain\Family\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Enums\FamilyMemberRole;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateFamilyAction
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(User $parent, string $name, ?string $timezone = null, ?string $ipAddress = null): Family
    {
        $hasExistingFamily = FamilyMember::query()
            ->where('user_id', $parent->id)
            ->where('status', 'active')
            ->exists();

        if ($hasExistingFamily) {
            throw ValidationException::withMessages([
                'name' => 'Akun ini sudah terhubung dengan sebuah Family World.',
            ]);
        }

        return DB::transaction(function () use ($parent, $name, $timezone, $ipAddress): Family {
            $family = Family::query()->create([
                'name' => trim($name),
                'slug' => $this->generateUniqueSlug($name),
                'family_code' => $this->generateUniqueFamilyCode(),
                'created_by' => $parent->id,
                'timezone' => $timezone ?: TimeHelper::operationalTimezone(),
                'status' => 'active',
            ]);

            FamilyMember::query()->create([
                'family_id' => $family->id,
                'user_id' => $parent->id,
                'role' => FamilyMemberRole::Parent->value,
                'status' => 'active',
                'joined_at' => TimeHelper::nowUtc(),
            ]);

            $this->auditLogger->log(
                action: 'family.created',
                actor: $parent,
                familyId: $family->id,
                subject: $family,
                metadata: ['name' => $family->name, 'family_code' => $family->family_code],
                ipAddress: $ipAddress,
            );

            return $family;
        });
    }

    private function generateUniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'keluarga';
        $candidate = $base;
        $counter = 1;

        while (Family::query()->where('slug', $candidate)->exists()) {
            $counter++;
            $candidate = $base.'-'.$counter;
        }

        return $candidate;
    }

    private function generateUniqueFamilyCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $part = '';
            for ($i = 0; $i < 4; $i++) {
                $part .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'FQ-'.$part;
        } while (Family::query()->where('family_code', $code)->exists());

        return $code;
    }
}
