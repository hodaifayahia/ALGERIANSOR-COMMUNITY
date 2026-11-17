<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State of a membership row: a pending request, a pending invitation, an active member or a banned member (a
 * banned member no longer sees the space, ADR P4-N).
 */
enum SpaceMemberStatus: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Pending = 'pending';
    case Invited = 'invited';
    case Active = 'active';
    case Banned = 'banned';

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Invited => 'info',
            self::Active => 'success',
            self::Banned => 'danger',
        };
    }
}
