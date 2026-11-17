<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Carbon\CarbonImmutable;
use Filament\Support\Contracts\HasLabel;

/**
 * How long a space moderator mutes a member (a muted member reads but cannot post or comment).
 */
enum MuteDuration: string implements HasLabel
{
    use HasTranslatedLabel;

    case Day = '1d';
    case Week = '7d';
    case Month = '30d';

    /**
     * The end of the mute, counted from now.
     */
    public function until(): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        return match ($this) {
            self::Day => $now->addDay(),
            self::Week => $now->addWeek(),
            self::Month => $now->addDays(30),
        };
    }
}
