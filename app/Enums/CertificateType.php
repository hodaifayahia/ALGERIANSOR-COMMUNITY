<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Models\Event;
use App\Models\Initiative;
use App\Models\Project;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Database\Eloquent\Model;

/**
 * Kind of a certificate (Phase 8 contract ADR P8-K) and the model it is issued for.
 */
enum CertificateType: string implements HasLabel
{
    use HasTranslatedLabel;

    case EventAttendance = 'event_attendance';
    case VolunteerHours = 'volunteer_hours';
    case ProjectAccepted = 'project_accepted';
    case Manual = 'manual';

    /**
     * @return class-string<Model>|null
     */
    public function subjectClass(): ?string
    {
        return match ($this) {
            self::EventAttendance => Event::class,
            self::VolunteerHours => Initiative::class,
            self::ProjectAccepted => Project::class,
            self::Manual => null,
        };
    }
}
