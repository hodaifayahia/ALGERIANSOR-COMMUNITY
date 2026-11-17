<?php

namespace App\Filament\Shared\Pages\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use LogicException;

/**
 * Helpers of the campus pages shared by several panels (ADR P56-A): the signed-in member and the current panel.
 */
trait CampusPage
{
    protected static function campusUser(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Whether the current panel is one of the given ids.
     */
    protected static function inPanel(string ...$panels): bool
    {
        return in_array(Filament::getCurrentPanel()?->getId(), $panels, true);
    }

    /**
     * In `/admin`, only administrators (not the media cell) use the campus pages.
     */
    protected static function isAdminPanelMember(User $user): bool
    {
        return static::inPanel('admin') && $user->isAdministrator();
    }

    protected function getMember(): User
    {
        $user = static::campusUser();

        if ($user === null) {
            throw new LogicException('A campus page needs a signed-in member.');
        }

        return $user;
    }
}
