<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Models\ProjectReview;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;
use Illuminate\Support\Facades\Gate;

/**
 * Rubric reviews of SRFP projects (Phase 7 contract §5.2). The assigned reviewer scores while the project is under
 * review; the committee (`View:Project`) reads every review and its private comment. The team sees only the public
 * comment and recommendation of submitted reviews, through its workspace (never through this policy).
 */
class ProjectReviewPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Project');
    }

    public function view(User $user, ProjectReview $review): bool
    {
        return $review->isReviewer($user) || $this->committee($user, $review, 'View:Project');
    }

    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Scoring: the reviewer, an active teacher participant, while the project is under review.
     */
    public function update(User $user, ProjectReview $review): bool
    {
        $project = $review->project;

        return $project !== null
            && $review->isReviewer($user)
            && $project->status === ProjectStatus::UnderReview
            && CampusParticipation::isTeacherParticipant($user, ProjectPolicy::FEATURE);
    }

    /**
     * Unassigning: committee members who may assign reviewers, pending reviews only.
     */
    public function delete(User $user, ProjectReview $review): bool
    {
        $project = $review->project;

        return $project !== null
            && ! $review->isSubmitted()
            && Gate::forUser($user)->allows('assignReviewers', $project);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function viewPrivateComment(User $user, ProjectReview $review): bool
    {
        return $review->isReviewer($user) || $this->committee($user, $review, 'View:Project');
    }

    private function committee(User $user, ProjectReview $review, string $permission): bool
    {
        $project = $review->project;

        return $project !== null && $user->checkPermissionTo($permission) && $this->sameInstitution($user, $project);
    }
}
