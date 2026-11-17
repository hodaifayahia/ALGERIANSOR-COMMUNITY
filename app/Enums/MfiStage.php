<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Stage of an MFI journey (Phase 7 contract §2): idea → validation → prototype → pitch → launch.
 */
enum MfiStage: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Idea = 'idea';
    case Validation = 'validation';
    case Prototype = 'prototype';
    case Pitch = 'pitch';
    case Launch = 'launch';

    /**
     * Position in the journey, 1 to 5.
     */
    public function position(): int
    {
        return match ($this) {
            self::Idea => 1,
            self::Validation => 2,
            self::Prototype => 3,
            self::Pitch => 4,
            self::Launch => 5,
        };
    }

    /**
     * The following stage, or null after launch.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Idea => self::Validation,
            self::Validation => self::Prototype,
            self::Prototype => self::Pitch,
            self::Pitch => self::Launch,
            self::Launch => null,
        };
    }

    public function isAtLeast(self $stage): bool
    {
        return $this->position() >= $stage->position();
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Idea => Heroicon::OutlinedLightBulb,
            self::Validation => Heroicon::OutlinedCheckBadge,
            self::Prototype => Heroicon::OutlinedWrenchScrewdriver,
            self::Pitch => Heroicon::OutlinedPresentationChartBar,
            self::Launch => Heroicon::OutlinedRocketLaunch,
        };
    }
}
