<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a volunteer in an initiative: active, withdrawn by themselves or removed by the supervisor.
 */
enum VolunteerStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Active = 'active';
    case Withdrawn = 'withdrawn';
    case Removed = 'removed';

    public function getColor(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Withdrawn => 'gray',
            self::Removed => 'danger',
        };
    }
}
