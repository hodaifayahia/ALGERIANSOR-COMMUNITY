<?php

namespace App\Policies;

use App\Models\InitiativeSession;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Initiative sessions follow their initiative for reading; written by InitiativeService only.
 */
class InitiativeSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, InitiativeSession $session): bool
    {
        $initiative = $session->initiative;

        return $initiative !== null && Gate::forUser($user)->allows('view', $initiative);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InitiativeSession $session): bool
    {
        return false;
    }

    public function delete(User $user, InitiativeSession $session): bool
    {
        return false;
    }
}
