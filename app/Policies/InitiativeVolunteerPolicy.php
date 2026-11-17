<?php

namespace App\Policies;

use App\Models\InitiativeVolunteer;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Volunteer rows follow their initiative for reading; written by InitiativeService only.
 */
class InitiativeVolunteerPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, InitiativeVolunteer $volunteer): bool
    {
        $initiative = $volunteer->initiative;

        return $initiative !== null && Gate::forUser($user)->allows('view', $initiative);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InitiativeVolunteer $volunteer): bool
    {
        return false;
    }

    public function delete(User $user, InitiativeVolunteer $volunteer): bool
    {
        return false;
    }
}
