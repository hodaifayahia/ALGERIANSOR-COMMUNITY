<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * "What you would like to contribute" on the "Become a partner" form (the contribution types of the Phase 3 form).
 */
enum PartnershipInterest: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case HostVolunteers = 'host_volunteers';
    case PublishOpportunities = 'publish_opportunities';
    case Sponsor = 'sponsor';
    case Expertise = 'expertise';
    case MediaCoverage = 'media_coverage';
    case Other = 'other';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::HostVolunteers => Heroicon::OutlinedHandRaised,
            self::PublishOpportunities => Heroicon::OutlinedBriefcase,
            self::Sponsor => Heroicon::OutlinedBanknotes,
            self::Expertise => Heroicon::OutlinedLightBulb,
            self::MediaCoverage => Heroicon::OutlinedMegaphone,
            self::Other => Heroicon::OutlinedEllipsisHorizontalCircle,
        };
    }
}
