<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Kind of a partner organisation (ADR-044): the union of Prompt #1 §5.11, the Phase 3 partner form and the
 * showcase dataset (database/data/showcase/partners.json).
 */
enum OrganizationType: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Company = 'company';
    case Startup = 'startup';
    case Association = 'association';
    case Ngo = 'ngo';
    case Cooperative = 'cooperative';
    case Foundation = 'foundation';
    case PublicInstitution = 'public_institution';
    case Media = 'media';
    case Training = 'training';
    case Other = 'other';

    /**
     * Maps a `type` value of the showcase dataset: `public_body` is a public institution, every other value is a case value.
     */
    public static function fromShowcase(string $value): self
    {
        return $value === 'public_body' ? self::PublicInstitution : self::from($value);
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Company => Heroicon::OutlinedBuildingOffice2,
            self::Startup => Heroicon::OutlinedRocketLaunch,
            self::Association => Heroicon::OutlinedUserGroup,
            self::Ngo => Heroicon::OutlinedHeart,
            self::Cooperative => Heroicon::OutlinedUsers,
            self::Foundation => Heroicon::OutlinedSparkles,
            self::PublicInstitution => Heroicon::OutlinedBuildingLibrary,
            self::Media => Heroicon::OutlinedNewspaper,
            self::Training => Heroicon::OutlinedAcademicCap,
            self::Other => Heroicon::OutlinedEllipsisHorizontalCircle,
        };
    }
}
