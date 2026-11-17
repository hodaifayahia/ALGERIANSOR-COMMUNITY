<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Kind of a community space (Phase 4): an ordinary space, or a club (officers, created in /admin only, ADR P4-K).
 */
enum SpaceKind: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Community = 'community';
    case Club = 'club';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Community => Heroicon::OutlinedUserGroup,
            self::Club => Heroicon::OutlinedFlag,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Community => 'primary',
            self::Club => 'accent',
        };
    }
}
