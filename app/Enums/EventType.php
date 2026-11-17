<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Type of an event (`events.type`).
 */
enum EventType: string implements HasLabel
{
    use HasTranslatedLabel;

    case Workshop = 'workshop';
    case FieldAction = 'field_action';
    case Conference = 'conference';
    case Campaign = 'campaign';
    case Other = 'other';
}
