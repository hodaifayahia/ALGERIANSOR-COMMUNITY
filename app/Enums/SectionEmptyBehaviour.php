<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * What a section without data does (contract §3.4): disappear, or render its empty state with a next action.
 */
enum SectionEmptyBehaviour: string implements HasLabel
{
    use HasTranslatedLabel;

    case Hide = 'hide';
    case EmptyState = 'empty_state';
}
