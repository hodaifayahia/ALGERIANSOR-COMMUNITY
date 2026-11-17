<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Priority of an announcement: urgent ones are listed first and always e-mailed (ADR P56-G).
 */
enum AnnouncementPriority: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Normal = 'normal';
    case Important = 'important';
    case Urgent = 'urgent';

    public function forcesMail(): bool
    {
        return $this === self::Urgent;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Normal => 'gray',
            self::Important => 'warning',
            self::Urgent => 'danger',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Normal => Heroicon::OutlinedMegaphone,
            self::Important => Heroicon::OutlinedExclamationCircle,
            self::Urgent => Heroicon::OutlinedExclamationTriangle,
        };
    }
}
