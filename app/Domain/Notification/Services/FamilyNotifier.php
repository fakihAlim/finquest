<?php

namespace App\Domain\Notification\Services;

use App\Domain\Family\Models\FamilyMember;
use App\Domain\Notification\Models\AppNotification;

class FamilyNotifier
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function notifyParents(int $familyId, string $type, string $title, string $body, array $data = []): void
    {
        $parentUserIds = FamilyMember::query()
            ->where('family_id', $familyId)
            ->where('role', 'parent')
            ->where('status', 'active')
            ->pluck('user_id');

        foreach ($parentUserIds as $parentUserId) {
            AppNotification::query()->create([
                'family_id' => $familyId,
                'user_id' => (int) $parentUserId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => $data,
            ]);
        }
    }
}
