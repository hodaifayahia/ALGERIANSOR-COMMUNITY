<?php

namespace App\Filament\AvatarProviders;

use App\Models\User;
use App\Support\Brand\IllustratedAvatars;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Default avatar of the panels: members without a photo get their illustrated avatar (the one they picked on the
 * profile page, or the one derived from their uuid). Other records keep the initials circle of
 * InitialsAvatarProvider. Both are served locally: nothing is requested from a third party.
 */
final class IllustratedAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        if ($record instanceof User) {
            return IllustratedAvatars::urlFor($record);
        }

        return (new InitialsAvatarProvider)->get($record);
    }
}
