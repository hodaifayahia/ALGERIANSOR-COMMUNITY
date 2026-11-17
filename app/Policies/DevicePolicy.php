<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;

/**
 * Devices (Phase 9 contract §5.2): each active member manages their own; nobody browses anyone else's (no Shield
 * permission, no administrator ability).
 */
class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, Device $device): bool
    {
        return $device->user_id === (int) $user->getKey();
    }

    /**
     * Inactive accounts never reach the API (EnsureApiAccountIsActive).
     */
    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Device $device): bool
    {
        return $device->user_id === (int) $user->getKey();
    }

    public function delete(User $user, Device $device): bool
    {
        return $device->user_id === (int) $user->getKey();
    }
}
