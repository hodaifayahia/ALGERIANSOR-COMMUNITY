<?php

namespace App\Listeners\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Records when a member last signed in (password, two-factor challenge or "remember me" cookie).
 * Saved quietly and without touching `updated_at`: signing in is not an edit of the account.
 */
class UpdateLastLoginAt
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        User::withoutTimestamps(fn (): bool => $user->forceFill(['last_login_at' => now()])->saveQuietly());
    }
}
