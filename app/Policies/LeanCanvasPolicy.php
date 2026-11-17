<?php

namespace App\Policies;

use App\Models\LeanCanvas;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Lean Canvas versions (Phase 7 contract §5.2): read like the journey; written by JourneyService only.
 */
class LeanCanvasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:MfiJourney');
    }

    public function view(User $user, LeanCanvas $canvas): bool
    {
        return $canvas->journey !== null && Gate::forUser($user)->allows('view', $canvas->journey);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, LeanCanvas $canvas): bool
    {
        return false;
    }

    public function delete(User $user, LeanCanvas $canvas): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
