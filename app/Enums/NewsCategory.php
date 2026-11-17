<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Category of a news post (Phase 8 contract §2), filter of the public `/news` page.
 */
enum NewsCategory: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Announcement = 'announcement';
    case EventRecap = 'event_recap';
    case Partnership = 'partnership';
    case Achievement = 'achievement';
    case Press = 'press';
    case Other = 'other';

    public function getColor(): string
    {
        return match ($this) {
            self::Announcement => 'primary',
            self::EventRecap => 'info',
            self::Partnership => 'success',
            self::Achievement => 'warning',
            self::Press => 'gray',
            self::Other => 'gray',
        };
    }
}
