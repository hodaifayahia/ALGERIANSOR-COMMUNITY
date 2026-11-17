<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Category of an SRFP project (Phase 7 contract §2).
 */
enum ProjectCategory: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Environment = 'environment';
    case Education = 'education';
    case Health = 'health';
    case Culture = 'culture';
    case Digital = 'digital';
    case Solidarity = 'solidarity';
    case CsrAccounting = 'csr_accounting';
    case Other = 'other';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Environment => Heroicon::OutlinedGlobeEuropeAfrica,
            self::Education => Heroicon::OutlinedAcademicCap,
            self::Health => Heroicon::OutlinedHeart,
            self::Culture => Heroicon::OutlinedBuildingLibrary,
            self::Digital => Heroicon::OutlinedComputerDesktop,
            self::Solidarity => Heroicon::OutlinedHandRaised,
            self::CsrAccounting => Heroicon::OutlinedCalculator,
            self::Other => Heroicon::OutlinedLightBulb,
        };
    }
}
