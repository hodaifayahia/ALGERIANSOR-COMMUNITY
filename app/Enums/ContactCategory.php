<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Topic of a contact-form message.
 */
enum ContactCategory: string implements HasLabel
{
    use HasTranslatedLabel;

    case Student = 'student';
    case Teacher = 'teacher';
    case Partnership = 'partnership';
    case Press = 'press';
    case Technical = 'technical';
}
