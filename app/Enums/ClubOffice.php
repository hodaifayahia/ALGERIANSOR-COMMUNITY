<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Officer title of a club member (`space_members.club_office`, one holder per club). Titles grant no power: powers
 * come from the space role (ADR P4-K).
 */
enum ClubOffice: string implements HasLabel
{
    use HasTranslatedLabel;

    case President = 'president';
    case Secretary = 'secretary';
    case Treasurer = 'treasurer';

    /**
     * Display order of the officers.
     */
    public function order(): int
    {
        return match ($this) {
            self::President => 1,
            self::Secretary => 2,
            self::Treasurer => 3,
        };
    }
}
