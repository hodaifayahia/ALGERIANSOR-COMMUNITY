<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Field of a talent profile (Phase 8 contract §2); a profile lists several.
 */
enum TalentCategory: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Programming = 'programming';
    case Design = 'design';
    case Media = 'media';
    case Writing = 'writing';
    case Languages = 'languages';
    case Arts = 'arts';
    case Sports = 'sports';
    case Entrepreneurship = 'entrepreneurship';
    case Research = 'research';
    case CommunityService = 'community_service';
    case Other = 'other';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Programming => Heroicon::OutlinedCodeBracket,
            self::Design => Heroicon::OutlinedSwatch,
            self::Media => Heroicon::OutlinedCamera,
            self::Writing => Heroicon::OutlinedPencilSquare,
            self::Languages => Heroicon::OutlinedLanguage,
            self::Arts => Heroicon::OutlinedPaintBrush,
            self::Sports => Heroicon::OutlinedTrophy,
            self::Entrepreneurship => Heroicon::OutlinedRocketLaunch,
            self::Research => Heroicon::OutlinedBeaker,
            self::CommunityService => Heroicon::OutlinedHandRaised,
            self::Other => Heroicon::OutlinedSparkles,
        };
    }
}
