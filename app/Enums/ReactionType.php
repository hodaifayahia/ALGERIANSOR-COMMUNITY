<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Reaction on a post or a comment (one per member per item; the same reaction again removes it).
 */
enum ReactionType: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Like = 'like';
    case Insightful = 'insightful';
    case Support = 'support';
    case Celebrate = 'celebrate';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Like => Heroicon::OutlinedHandThumbUp,
            self::Insightful => Heroicon::OutlinedLightBulb,
            self::Support => Heroicon::OutlinedHeart,
            self::Celebrate => Heroicon::OutlinedSparkles,
        };
    }
}
