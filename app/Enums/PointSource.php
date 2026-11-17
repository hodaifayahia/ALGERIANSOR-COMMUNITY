<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Origin of a points ledger entry (Phase 8 contract ADR P8-H): automatic sources are written by the observers with the
 * value of `asr.recognition.points.<source>`; manual entries are adjustments by administrators.
 */
enum PointSource: string implements HasLabel
{
    use HasTranslatedLabel;

    case EventAttended = 'event_attended';
    case VolunteerHours = 'volunteer_hours';
    case ProjectAccepted = 'project_accepted';
    case BestAnswer = 'best_answer';
    case Manual = 'manual';

    public function isAutomatic(): bool
    {
        return $this !== self::Manual;
    }

    /**
     * Key under `asr.recognition.points`.
     */
    public function configKey(): string
    {
        return $this->value;
    }

    /**
     * @return list<self>
     */
    public static function automatic(): array
    {
        return array_values(array_filter(self::cases(), fn (self $source): bool => $source->isAutomatic()));
    }
}
