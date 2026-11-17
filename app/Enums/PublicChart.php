<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Public impact charts (contract §6.2). Labels come from landing-copy.json > impact.charts.
 */
enum PublicChart: string implements HasLabel
{
    use HasTranslatedLabel;

    case HoursPerMonth = 'hours_per_month';
    case MembersByFaculty = 'members_by_faculty';
    case InitiativesPerSdg = 'initiatives_per_sdg';
}
