<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Kind of outlet of a press mention ("they talk about us").
 */
enum MediaMentionKind: string implements HasLabel
{
    use HasTranslatedLabel;

    case Press = 'press';
    case Online = 'online';
    case Tv = 'tv';
    case Radio = 'radio';
    case Podcast = 'podcast';

    /**
     * Lucide icon name (in IconCatalog::NAMES).
     */
    public function icon(): string
    {
        return match ($this) {
            self::Press => 'newspaper',
            self::Online => 'globe',
            self::Tv => 'presentation',
            self::Radio => 'radio-tower',
            self::Podcast => 'message-circle',
        };
    }
}
