<?php

namespace App\Policies;

use App\Enums\InitiativeStatus;
use App\Enums\VolunteerStatus;
use App\Models\Initiative;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * Volunteering initiatives (Phases 5-6 contract §5.3, ADR P56-L). Administrators act through the `activities`
 * permissions on their institution; teachers supervise their own initiatives; participants see the initiatives of
 * their institution that are not drafts, sign up, withdraw and log hours.
 */
class InitiativePolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Initiative') || CampusParticipation::isParticipant($user, 'initiatives');
    }

    public function view(User $user, Initiative $initiative): bool
    {
        if (! $this->sameInstitution($user, $initiative)) {
            return false;
        }

        if ($user->checkPermissionTo('View:Initiative') || $this->isSupervisor($user, $initiative)) {
            return true;
        }

        return CampusParticipation::isParticipant($user, 'initiatives') && $initiative->status !== InitiativeStatus::Draft;
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Initiative') || CampusParticipation::isTeacherParticipant($user, 'initiatives');
    }

    public function update(User $user, Initiative $initiative): bool
    {
        return $this->sameInstitution($user, $initiative)
            && ($user->checkPermissionTo('Update:Initiative') || $this->isSupervisor($user, $initiative));
    }

    public function delete(User $user, Initiative $initiative): bool
    {
        return $this->sameInstitution($user, $initiative)
            && ($user->checkPermissionTo('Delete:Initiative') || $this->isSupervisor($user, $initiative));
    }

    public function restore(User $user, Initiative $initiative): bool
    {
        return $this->sameInstitution($user, $initiative) && $user->checkPermissionTo('Restore:Initiative');
    }

    public function forceDelete(User $user, Initiative $initiative): bool
    {
        return $this->sameInstitution($user, $initiative) && $user->checkPermissionTo('ForceDelete:Initiative');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Initiative');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Participants of the initiative's institution while it is open with slots left, except its supervisor and
     * its active volunteers.
     */
    public function signUp(User $user, Initiative $initiative): bool
    {
        return CampusParticipation::isParticipant($user, 'initiatives')
            && $this->sameInstitution($user, $initiative)
            && $initiative->status->acceptsVolunteers()
            && $initiative->slotsLeft() !== 0
            && ! $initiative->isSupervisedBy($user)
            && ! $this->isActiveVolunteer($user, $initiative);
    }

    public function withdraw(User $user, Initiative $initiative): bool
    {
        return $this->isActiveVolunteer($user, $initiative);
    }

    public function logHours(User $user, Initiative $initiative): bool
    {
        return $initiative->status->acceptsHours()
            && CampusParticipation::isParticipant($user, 'initiatives')
            && $this->isActiveVolunteer($user, $initiative);
    }

    public function reviewHours(User $user, Initiative $initiative): bool
    {
        return $this->update($user, $initiative);
    }

    private function isActiveVolunteer(User $user, Initiative $initiative): bool
    {
        return $initiative->volunteers()
            ->where('user_id', $user->getKey())
            ->where('status', VolunteerStatus::Active->value)
            ->exists();
    }

    /**
     * The supervisor, while still an active member (teachers: while participating).
     */
    private function isSupervisor(User $user, Initiative $initiative): bool
    {
        return $initiative->isSupervisedBy($user)
            && ($user->isAdministrator() ? $user->isActive() : CampusParticipation::isParticipant($user, 'initiatives'));
    }
}
