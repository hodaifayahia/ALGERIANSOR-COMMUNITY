<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of an event registration: holding a seat, waiting for one (promoted automatically when a seat frees up), or
 * cancelled.
 */
enum RegistrationStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Registered = 'registered';
    case Waitlisted = 'waitlisted';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this === self::Registered || $this === self::Waitlisted;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Registered => 'success',
            self::Waitlisted => 'warning',
            self::Cancelled => 'gray',
        };
    }
}
