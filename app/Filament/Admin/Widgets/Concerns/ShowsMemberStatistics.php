<?php

namespace App\Filament\Admin\Widgets\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;

/**
 * Membership widgets are shown to members allowed to list accounts (UserPolicy::viewAny), i.e.
 * administrators; media-cell members get the welcome card instead.
 */
trait ShowsMemberStatistics
{
    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->can('viewAny', User::class);
    }
}
