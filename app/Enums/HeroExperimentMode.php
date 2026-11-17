<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Hero A/B switch: one active variant for everyone, or a split between variants a and b.
 */
enum HeroExperimentMode: string implements HasLabel
{
    use HasTranslatedLabel;

    case Single = 'single';
    case Split = 'split';
}
