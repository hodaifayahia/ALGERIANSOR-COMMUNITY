<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Carbon\CarbonImmutable;
use Filament\Support\Contracts\HasLabel;

/**
 * Period of the leaderboard and of the points totals (Phase 8 contract ADR P8-J).
 */
enum LeaderboardPeriod: string implements HasLabel
{
    use HasTranslatedLabel;

    case AllTime = 'all';
    case Month = 'month';

    /**
     * Start of the period, null for all time.
     */
    public function since(): ?CarbonImmutable
    {
        return match ($this) {
            self::AllTime => null,
            self::Month => CarbonImmutable::now()->startOfMonth(),
        };
    }
}
