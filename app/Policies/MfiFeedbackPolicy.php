<?php

namespace App\Policies;

use App\Models\MfiFeedback;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mentor feedback on MFI journeys (Phase 7 contract §5.2): read like the journey; written by JourneyService only.
 */
class MfiFeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:MfiJourney');
    }

    public function view(User $user, MfiFeedback $feedback): bool
    {
        return $feedback->journey !== null && Gate::forUser($user)->allows('view', $feedback->journey);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MfiFeedback $feedback): bool
    {
        return false;
    }

    public function delete(User $user, MfiFeedback $feedback): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
