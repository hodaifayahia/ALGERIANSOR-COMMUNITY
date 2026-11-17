<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of agreement: framework agreement, partnership agreement or memorandum of understanding.
 */
enum AgreementType: string implements HasLabel
{
    use HasTranslatedLabel;

    case Framework = 'framework';
    case Partnership = 'partnership';
    case Mou = 'mou';
}
