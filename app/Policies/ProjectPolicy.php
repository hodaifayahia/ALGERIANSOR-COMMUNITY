<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Models\Project;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Settings\ProjectSettings;
use App\Support\Campus\CampusParticipation;

/**
 * SRFP projects (Phase 7 contract §5.2, ADR P7-B). The committee acts through the `*:Project` permissions on its
 * institution; leads and members of the team, assigned reviewers and voters act through rules while the `projects`
 * module is on.
 */
class ProjectPolicy
{
    use ChecksInstitution;

    public const string FEATURE = 'projects';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Project') || CampusParticipation::isParticipant($user, self::FEATURE);
    }

    public function view(User $user, Project $project): bool
    {
        if (! $this->sameInstitution($user, $project)) {
            return false;
        }

        if ($user->checkPermissionTo('View:Project') || $project->isMember($user) || $this->isReviewer($user, $project)) {
            return true;
        }

        return CampusParticipation::isParticipant($user, self::FEATURE)
            && $project->status->isShowcased()
            && $project->voting_starts_at !== null;
    }

    public function create(User $user): bool
    {
        return $this->isStudentParticipant($user);
    }

    /**
     * The content: team members while a draft or after changes were requested.
     */
    public function update(User $user, Project $project): bool
    {
        return $this->isActiveTeamMember($user, $project) && $project->status->isEditableByTeam();
    }

    public function manageTeam(User $user, Project $project): bool
    {
        return $this->isActiveLead($user, $project) && $project->status->isEditableByTeam();
    }

    public function leave(User $user, Project $project): bool
    {
        return $project->isMember($user) && ! $project->isLead($user);
    }

    public function submit(User $user, Project $project): bool
    {
        return $this->isActiveLead($user, $project)
            && $project->status->isEditableByTeam()
            && ($project->status->canTransitionTo(ProjectStatus::Submitted) || $project->status->canTransitionTo(ProjectStatus::UnderReview));
    }

    public function withdraw(User $user, Project $project): bool
    {
        return $this->isActiveLead($user, $project) && $project->status === ProjectStatus::Submitted;
    }

    public function delete(User $user, Project $project): bool
    {
        if ($this->isActiveLead($user, $project) && $project->status === ProjectStatus::Draft) {
            return true;
        }

        return $this->committee($user, $project, 'Delete:Project');
    }

    public function restore(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'Restore:Project');
    }

    public function forceDelete(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'ForceDelete:Project');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Project');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function assignReviewers(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'Update:Project')
            && in_array($project->status, [ProjectStatus::Submitted, ProjectStatus::UnderReview], true);
    }

    public function decide(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'Update:Project') && $project->status === ProjectStatus::UnderReview;
    }

    public function start(User $user, Project $project): bool
    {
        return $project->status === ProjectStatus::Accepted
            && ($this->isActiveLead($user, $project) || $this->committee($user, $project, 'Update:Project'));
    }

    public function complete(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'Update:Project') && $project->status === ProjectStatus::InProgress;
    }

    public function manageVoting(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'Update:Project')
            && $project->status->isShowcased()
            && ProjectSettings::votingEnabled();
    }

    /**
     * Participants of the project's institution while its window is open, except its team (ADR P7-F).
     */
    public function vote(User $user, Project $project): bool
    {
        return ProjectSettings::votingEnabled()
            && CampusParticipation::isParticipant($user, self::FEATURE)
            && $this->sameInstitution($user, $project)
            && $project->status->isShowcased()
            && $project->votingIsOpen()
            && ! $project->isMember($user);
    }

    public function viewVoteCount(User $user, Project $project): bool
    {
        return $this->committee($user, $project, 'View:Project') || $project->votingHasClosed();
    }

    public function downloadAttachments(User $user, Project $project): bool
    {
        return $this->view($user, $project)
            && ($project->isMember($user) || $this->isReviewer($user, $project) || $user->checkPermissionTo('View:Project'));
    }

    private function committee(User $user, Project $project, string $permission): bool
    {
        return $user->checkPermissionTo($permission) && $this->sameInstitution($user, $project);
    }

    private function isReviewer(User $user, Project $project): bool
    {
        return $project->reviews()->where('reviewer_id', $user->getKey())->exists();
    }

    private function isStudentParticipant(User $user): bool
    {
        return CampusParticipation::isParticipant($user, self::FEATURE) && $user->primaryRole() === Role::Student;
    }

    private function isActiveTeamMember(User $user, Project $project): bool
    {
        return $this->isStudentParticipant($user) && $this->sameInstitution($user, $project) && $project->isMember($user);
    }

    private function isActiveLead(User $user, Project $project): bool
    {
        return $this->isActiveTeamMember($user, $project) && $project->isLead($user);
    }
}
