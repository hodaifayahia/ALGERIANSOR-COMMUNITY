<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\MfiJourney;
use App\Models\PitchEntry;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * MFI incubator journeys (Phase 7 contract §5.2, ADR P7-B). The student owns the journey; the mentor (a teacher the
 * student chose) reviews stages and posts feedback; the committee acts through the `*:MfiJourney` permissions on its
 * institution; jurors of a pitch day read the journeys entered in it.
 */
class MfiJourneyPolicy
{
    use ChecksInstitution;

    public const string FEATURE = 'incubator';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:MfiJourney') || CampusParticipation::isParticipant($user, self::FEATURE);
    }

    public function view(User $user, MfiJourney $journey): bool
    {
        if ($journey->isOwnedBy($user) || $journey->isMentoredBy($user)) {
            return true;
        }

        if ($this->committee($user, $journey, 'View:MfiJourney')) {
            return true;
        }

        return $this->sameInstitution($user, $journey)
            && PitchEntry::query()
                ->where('mfi_journey_id', $journey->getKey())
                ->whereHas('pitchDay.jurors', fn ($query) => $query->whereKey($user->getKey()))
                ->exists();
    }

    /**
     * Student participants without a journey (deleted journeys included: one per student).
     */
    public function create(User $user): bool
    {
        return $this->isStudentParticipant($user)
            && ! MfiJourney::withoutInstitutionScope()->withTrashed()->where('user_id', $user->getKey())->exists();
    }

    /**
     * Details, canvas, mentor choice and project link: the owner until launch.
     */
    public function update(User $user, MfiJourney $journey): bool
    {
        return $journey->isOwnedBy($user) && $this->isStudentParticipant($user) && ! $journey->isLaunched();
    }

    public function submitStage(User $user, MfiJourney $journey): bool
    {
        return $this->update($user, $journey) && ! $journey->pendingSubmission()->exists();
    }

    /**
     * Feedback: the mentor while a teacher participant, or the committee.
     */
    public function mentor(User $user, MfiJourney $journey): bool
    {
        if ($journey->isMentoredBy($user) && CampusParticipation::isTeacherParticipant($user, self::FEATURE) && $this->sameInstitution($user, $journey)) {
            return true;
        }

        return $this->committee($user, $journey, 'Update:MfiJourney');
    }

    public function reviewStage(User $user, MfiJourney $journey): bool
    {
        return ! $journey->isOwnedBy($user) && $this->mentor($user, $journey);
    }

    public function assignMentor(User $user, MfiJourney $journey): bool
    {
        return $this->committee($user, $journey, 'Update:MfiJourney');
    }

    public function delete(User $user, MfiJourney $journey): bool
    {
        return $this->committee($user, $journey, 'Delete:MfiJourney');
    }

    public function restore(User $user, MfiJourney $journey): bool
    {
        return $this->committee($user, $journey, 'Restore:MfiJourney');
    }

    public function forceDelete(User $user, MfiJourney $journey): bool
    {
        return $this->committee($user, $journey, 'ForceDelete:MfiJourney');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:MfiJourney');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    private function committee(User $user, MfiJourney $journey, string $permission): bool
    {
        return $user->checkPermissionTo($permission) && $this->sameInstitution($user, $journey);
    }

    private function isStudentParticipant(User $user): bool
    {
        return CampusParticipation::isParticipant($user, self::FEATURE) && $user->primaryRole() === Role::Student;
    }
}
