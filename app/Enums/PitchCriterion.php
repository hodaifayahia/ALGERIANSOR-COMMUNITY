<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Fixed pitch-day criteria (Phase 7 contract §2, ADR P7-E), equally weighted.
 */
enum PitchCriterion: string implements HasLabel
{
    use HasTranslatedLabel;

    case Problem = 'problem';
    case Solution = 'solution';
    case Market = 'market';
    case Team = 'team';
    case Presentation = 'presentation';
}
