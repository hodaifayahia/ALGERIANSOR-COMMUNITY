<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a volunteering initiative: sign-ups only while open, hours while open, closed or completed.
 */
enum InitiativeStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Completed = 'completed';

    public function acceptsVolunteers(): bool
    {
        return $this === self::Open;
    }

    public function acceptsHours(): bool
    {
        return $this !== self::Draft;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Open => 'success',
            self::Closed => 'warning',
            self::Completed => 'info',
        };
    }
}
