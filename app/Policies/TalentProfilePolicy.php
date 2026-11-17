<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\TalentProfile;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * Talent profiles (Phase 8 contract §5.2, ADR P8-B/P8-C). Students own their profile while the `talents` module is
 * on; participants, partners and holders of `ViewAny:TalentProfile` read the directory with the visibility rules
 * (TalentProfile::visibleTo / isVisibleTo); `Update:TalentProfile` hides or shows profiles of the institution.
 */
class TalentProfilePolicy
{
    use ChecksInstitution;

    public const string FEATURE = 'talents';

    public function viewAny(User $user): bool
    {
        if (! CampusParticipation::featureOn(self::FEATURE) || ! $user->isActive()) {
            return false;
        }

        return CampusParticipation::isParticipant($user, self::FEATURE)
            || $user->isPartner()
            || $user->checkPermissionTo('ViewAny:TalentProfile');
    }

    public function view(User $user, TalentProfile $profile): bool
    {
        if ($this->isOwner($user, $profile)) {
            return true;
        }

        return CampusParticipation::featureOn(self::FEATURE) && $this->viewAny($user) && $profile->isVisibleTo($user);
    }

    /**
     * Student participants without a profile yet (trashed ones included).
     */
    public function create(User $user): bool
    {
        return CampusParticipation::isParticipant($user, self::FEATURE)
            && $user->primaryRole() === Role::Student
            && ! TalentProfile::withoutInstitutionScope()->withTrashed()->where('user_id', $user->getKey())->exists();
    }

    public function update(User $user, TalentProfile $profile): bool
    {
        return $this->isOwner($user, $profile) && $user->isActive() && CampusParticipation::featureOn(self::FEATURE);
    }

    public function delete(User $user, TalentProfile $profile): bool
    {
        return $this->isOwner($user, $profile);
    }

    public function restore(User $user, TalentProfile $profile): bool
    {
        return false;
    }

    public function forceDelete(User $user, TalentProfile $profile): bool
    {
        return false;
    }

    /**
     * Hide or show a profile in the directories (administrators of its institution, or national).
     */
    public function hide(User $user, TalentProfile $profile): bool
    {
        return $user->checkPermissionTo('Update:TalentProfile') && $this->sameInstitution($user, $profile);
    }

    public function downloadPortfolio(User $user, TalentProfile $profile): bool
    {
        return $this->view($user, $profile);
    }

    private function isOwner(User $user, TalentProfile $profile): bool
    {
        return $profile->user_id === $user->getKey();
    }
}
