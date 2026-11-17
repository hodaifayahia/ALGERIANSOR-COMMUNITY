<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * A reviewer's recommendation on an SRFP project (Phase 7 contract §2).
 */
enum ReviewRecommendation: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Accept = 'accept';
    case Revise = 'revise';
    case Reject = 'reject';

    public function getColor(): string
    {
        return match ($this) {
            self::Accept => 'success',
            self::Revise => 'warning',
            self::Reject => 'danger',
        };
    }
}
