<?php

namespace App\Policies;

use App\Models\PitchEntry;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Pitch entries (Phase 7 contract §5.2): read like the pitch day, and by the journey's owner once the day is closed;
 * written by PitchDayService only.
 */
class PitchEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PitchDay');
    }

    public function view(User $user, PitchEntry $entry): bool
    {
        $day = $entry->pitchDay;

        if ($day === null) {
            return false;
        }

        return Gate::forUser($user)->allows('view', $day)
            || ($day->isClosed() && $entry->journey !== null && $entry->journey->isOwnedBy($user));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PitchEntry $entry): bool
    {
        return false;
    }

    public function delete(User $user, PitchEntry $entry): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
