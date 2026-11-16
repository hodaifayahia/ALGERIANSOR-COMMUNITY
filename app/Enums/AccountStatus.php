<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum AccountStatus: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Rejected = 'rejected';

    /**
     * Pending accounts may sign in (to verify their email and see the pending page); suspended and rejected may not.
     */
    public function canSignIn(): bool
    {
        return match ($this) {
            self::Pending, self::Active => true,
            self::Suspended, self::Rejected => false,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Active => 'success',
            self::Suspended => 'danger',
            self::Rejected => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Pending => Heroicon::OutlinedClock,
            self::Active => Heroicon::OutlinedCheckCircle,
            self::Suspended => Heroicon::OutlinedNoSymbol,
            self::Rejected => Heroicon::OutlinedXCircle,
        };
    }
}
