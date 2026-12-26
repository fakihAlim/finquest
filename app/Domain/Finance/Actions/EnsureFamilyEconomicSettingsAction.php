<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Models\FamilyEconomicSetting;

class EnsureFamilyEconomicSettingsAction
{
    public function execute(Family $family): FamilyEconomicSetting
    {
        return FamilyEconomicSetting::query()->firstOrCreate(
            ['family_id' => $family->id],
            [
                'max_manual_allowance' => 1000000,
                'max_scheduled_allowance' => 1000000,
                'allow_child_deposits' => true,
                'settings' => null,
            ],
        );
    }
}
