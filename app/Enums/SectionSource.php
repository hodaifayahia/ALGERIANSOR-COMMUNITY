<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Where a section payload comes from (contract §3.4): live data, demo showcase data, CMS content only, or nothing.
 */
enum SectionSource: string implements HasLabel
{
    use HasTranslatedLabel;

    case Live = 'live';
    case Showcase = 'showcase';
    case Static = 'static';
    case Empty = 'empty';
}
