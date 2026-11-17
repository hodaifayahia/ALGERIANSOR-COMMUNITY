<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * How members enter a space: open (join at once), on request (approved by the owner or a moderator) or by
 * invitation only (the space is invisible to non-members, ADR P4-N).
 */
enum SpaceAccess: string implements HasColor, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Open = 'open';
    case Request = 'request';
    case Invite = 'invite';

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Open => Heroicon::OutlinedGlobeAlt,
            self::Request => Heroicon::OutlinedHandRaised,
            self::Invite => Heroicon::OutlinedLockClosed,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Request => 'warning',
            self::Invite => 'gray',
        };
    }

    /**
     * One sentence explaining the access mode to members (`community.access_help.<value>`).
     */
    public function description(): string
    {
        $key = 'community.access_help.'.$this->value;
        $description = __($key);

        return is_string($description) ? $description : $key;
    }
}
