<?php

namespace App\Policies;

use App\Models\PitchScore;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Jurors' scores (Phase 7 contract §5.2): read like their entry; written by PitchDayService only.
 */
class PitchScorePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PitchDay');
    }

    public function view(User $user, PitchScore $score): bool
    {
        return $score->entry !== null && Gate::forUser($user)->allows('view', $score->entry);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PitchScore $score): bool
    {
        return false;
    }

    public function delete(User $user, PitchScore $score): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
