<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Role of a member inside a space (`space_members.role`). The owner and the moderators moderate the space; the
 * Arabic label «منسّق» keeps «المشرف» free for Phase 6.
 */
enum SpaceRole: string implements HasColor, HasLabel
{
    use HasTranslatedLabel;

    case Owner = 'owner';
    case Moderator = 'moderator';
    case Member = 'member';

    public function canModerate(): bool
    {
        return $this === self::Owner || $this === self::Moderator;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Moderator => 'info',
            self::Member => 'gray',
        };
    }
}
