<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Public impact counters (contract §6.2). Labels come from landing-copy.json > impact.counters.
 */
enum PublicMetric: string implements HasLabel
{
    use HasTranslatedLabel;

    case Members = 'members';
    case Students = 'students';
    case Teachers = 'teachers';
    case Staff = 'staff';
    case VerifiedHours = 'verified_hours';
    case InitiativesCompleted = 'initiatives_completed';
    case Beneficiaries = 'beneficiaries';
    case Partners = 'partners';
    case ProjectsIncubated = 'projects_incubated';
    case AppDownloads = 'app_downloads';
}
