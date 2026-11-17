<?php

namespace App\Policies;

use App\Models\AnnouncementRead;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Read receipts: the member's own, and every receipt of an announcement whose read report the user may see.
 */
class AnnouncementReadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AnnouncementRead $read): bool
    {
        if ($read->user_id === (int) $user->getKey()) {
            return true;
        }

        $announcement = $read->announcement;

        return $announcement !== null && Gate::forUser($user)->allows('viewReadReport', $announcement);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AnnouncementRead $read): bool
    {
        return false;
    }

    public function delete(User $user, AnnouncementRead $read): bool
    {
        return false;
    }
}
