<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * Who may see a member profile (talent directory, community pages).
 */
enum ProfileVisibility: string implements HasDescription, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Public = 'public';
    case Platform = 'platform';
    case Private = 'private';

    public function getDescription(): string
    {
        $key = 'enums.profile_visibility_description.'.$this->value;
        $description = __($key);

        return is_string($description) ? $description : $key;
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Public => Heroicon::OutlinedGlobeAlt,
            self::Platform => Heroicon::OutlinedUserGroup,
            self::Private => Heroicon::OutlinedLockClosed,
        };
    }
}
