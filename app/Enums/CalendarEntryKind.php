<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Origin of a calendar entry (CalendarFeed): an event the member organises, an event they registered for, or a
 * session of an initiative they volunteer in or supervise.
 */
enum CalendarEntryKind: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case OrganisedEvent = 'organised_event';
    case RegisteredEvent = 'registered_event';
    case InitiativeSession = 'initiative_session';

    public function getColor(): string
    {
        return match ($this) {
            self::OrganisedEvent => 'primary',
            self::RegisteredEvent => 'info',
            self::InitiativeSession => 'success',
        };
    }
}
