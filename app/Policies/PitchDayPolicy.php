<?php

namespace App\Policies;

use App\Enums\PitchDayStatus;
use App\Models\PitchDay;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Pitch days (Phase 7 contract §5.2). Administrators act through the `*:PitchDay` permissions on their institution;
 * jurors read the pitch days they sit on and score their entries while scoring is open.
 */
class PitchDayPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PitchDay');
    }

    public function view(User $user, PitchDay $day): bool
    {
        return $this->sameInstitution($user, $day)
            && ($user->checkPermissionTo('View:PitchDay') || ($user->isActive() && $day->isJuror($user)));
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:PitchDay');
    }

    public function update(User $user, PitchDay $day): bool
    {
        return $this->committee($user, $day, 'Update:PitchDay');
    }

    public function delete(User $user, PitchDay $day): bool
    {
        return $this->committee($user, $day, 'Delete:PitchDay');
    }

    public function restore(User $user, PitchDay $day): bool
    {
        return $this->committee($user, $day, 'Restore:PitchDay');
    }

    public function forceDelete(User $user, PitchDay $day): bool
    {
        return $this->committee($user, $day, 'ForceDelete:PitchDay');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:PitchDay');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function manageJury(User $user, PitchDay $day): bool
    {
        return $this->update($user, $day) && ! $day->isClosed();
    }

    public function manageEntries(User $user, PitchDay $day): bool
    {
        return $this->update($user, $day) && ! $day->isClosed();
    }

    public function openScoring(User $user, PitchDay $day): bool
    {
        return $this->update($user, $day)
            && $day->status === PitchDayStatus::Draft
            && $day->jurors()->exists()
            && $day->entries()->exists();
    }

    public function close(User $user, PitchDay $day): bool
    {
        return $this->update($user, $day) && $day->status === PitchDayStatus::Scoring;
    }

    public function score(User $user, PitchDay $day): bool
    {
        return $user->isActive()
            && $day->status === PitchDayStatus::Scoring
            && $this->sameInstitution($user, $day)
            && $day->isJuror($user);
    }

    private function committee(User $user, PitchDay $day, string $permission): bool
    {
        return $user->checkPermissionTo($permission) && $this->sameInstitution($user, $day);
    }
}
