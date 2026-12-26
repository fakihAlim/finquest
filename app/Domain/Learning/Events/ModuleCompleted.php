<?php

namespace App\Domain\Learning\Events;

use App\Domain\Learning\Models\LearningModule;
use App\Domain\Player\Models\PlayerProfile;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ModuleCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly PlayerProfile $player,
        public readonly LearningModule $module,
    ) {}
}
