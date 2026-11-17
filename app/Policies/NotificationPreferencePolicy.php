<?php

namespace App\Policies;

use App\Models\NotificationPreference;
use App\Models\User;

/**
 * Notification preferences: each member manages their own (NotificationPreferences::set()).
 */
class NotificationPreferencePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, NotificationPreference $preference): bool
    {
        return $preference->user_id === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function update(User $user, NotificationPreference $preference): bool
    {
        return $preference->user_id === (int) $user->getKey();
    }

    public function delete(User $user, NotificationPreference $preference): bool
    {
        return $preference->user_id === (int) $user->getKey();
    }
}
