<?php

namespace App\Policies;

use App\Models\MfiStageSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * MFI stage submissions (Phase 7 contract §5.2): read like the journey; reviewed (approve / return) by the mentor or
 * the committee while pending; written by JourneyService only.
 */
class MfiStageSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:MfiJourney');
    }

    public function view(User $user, MfiStageSubmission $submission): bool
    {
        return $submission->journey !== null && Gate::forUser($user)->allows('view', $submission->journey);
    }

    public function review(User $user, MfiStageSubmission $submission): bool
    {
        return $submission->journey !== null
            && $submission->isPending()
            && Gate::forUser($user)->allows('reviewStage', $submission->journey);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MfiStageSubmission $submission): bool
    {
        return false;
    }

    public function delete(User $user, MfiStageSubmission $submission): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
