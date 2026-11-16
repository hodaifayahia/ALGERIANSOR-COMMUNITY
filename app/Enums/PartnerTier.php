<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Display tier of a partner organisation on the public site (Prompt #1 §5.11). Null on an organisation means
 * "no display tier". Sponsorship levels are a different concept (Phase 12).
 */
enum PartnerTier: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Strategic = 'strategic';
    case Supporting = 'supporting';
    case Media = 'media';

    /**
     * Maps a `tier` value of the showcase dataset (database/data/showcase/partners.json).
     */
    public static function fromShowcase(string $value): self
    {
        return match ($value) {
            'strategic' => self::Strategic,
            'partner', 'supporter', 'supporting' => self::Supporting,
            'media' => self::Media,
            default => self::from($value),
        };
    }

    /**
     * Display order (strategic partners first).
     */
    public function order(): int
    {
        return match ($this) {
            self::Strategic => 1,
            self::Supporting => 2,
            self::Media => 3,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Strategic => 'primary',
            self::Supporting => 'accent',
            self::Media => 'warning',
        };
    }
}
