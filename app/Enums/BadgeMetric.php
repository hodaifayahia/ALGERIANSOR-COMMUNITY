<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * What a badge rule measures (Phase 8 contract ADR P8-I): total points, or the count (hours for volunteering) of one
 * automatic points source.
 */
enum BadgeMetric: string implements HasLabel
{
    use HasTranslatedLabel;

    case TotalPoints = 'total_points';
    case EventsAttended = 'events_attended';
    case VolunteerHours = 'volunteer_hours';
    case ProjectsAccepted = 'projects_accepted';
    case BestAnswers = 'best_answers';

    /**
     * The ledger source counted by the metric, null for the total of points.
     */
    public function source(): ?PointSource
    {
        return match ($this) {
            self::TotalPoints => null,
            self::EventsAttended => PointSource::EventAttended,
            self::VolunteerHours => PointSource::VolunteerHours,
            self::ProjectsAccepted => PointSource::ProjectAccepted,
            self::BestAnswers => PointSource::BestAnswer,
        };
    }
}
