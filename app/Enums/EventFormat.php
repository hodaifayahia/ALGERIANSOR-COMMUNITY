<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Where an event takes place: on site (needs a location), online (needs a link) or both.
 */
enum EventFormat: string implements HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case OnSite = 'on_site';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function needsLocation(): bool
    {
        return $this === self::OnSite || $this === self::Hybrid;
    }

    public function needsLink(): bool
    {
        return $this === self::Online || $this === self::Hybrid;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::OnSite => Heroicon::OutlinedMapPin,
            self::Online => Heroicon::OutlinedVideoCamera,
            self::Hybrid => Heroicon::OutlinedArrowsRightLeft,
        };
    }
}
