<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a pitch day (Phase 7 contract §2): draft (jury and entries), scoring, closed (ranked).
 */
enum PitchDayStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Draft = 'draft';
    case Scoring = 'scoring';
    case Closed = 'closed';

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Scoring => 'warning',
            self::Closed => 'success',
        };
    }
}
