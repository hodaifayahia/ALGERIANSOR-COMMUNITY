<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Groups of the team section: the ALGERIANSOR COMMUNITY team, then the university coordinators.
 */
enum TeamGroup: string implements HasLabel
{
    use HasTranslatedLabel;

    case Community = 'community';
    case University = 'university';

    public function order(): int
    {
        return match ($this) {
            self::Community => 1,
            self::University => 2,
        };
    }
}
