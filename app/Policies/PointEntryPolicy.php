<?php

namespace App\Policies;

use App\Models\PointEntry;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * Points ledger (Phase 8 contract §5.2, ADR P8-H): append-only. Administrators read the ledger of their institution
 * (`*:PointEntry`), members read their own rows, manual adjustments need `Create:PointEntry` while the
 * `gamification` module is on; nobody edits or deletes rows (reversals are PointsLedger-only).
 */
class PointEntryPolicy
{
    use ChecksInstitution;

    public const string FEATURE = 'gamification';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:PointEntry');
    }

    public function view(User $user, PointEntry $entry): bool
    {
        if ($entry->user_id === $user->getKey()) {
            return true;
        }

        return $user->checkPermissionTo('View:PointEntry') && $this->sameInstitution($user, $entry);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:PointEntry') && CampusParticipation::featureOn(self::FEATURE);
    }

    /**
     * A manual adjustment for this member: same institution unless national. Check it with
     * `can('adjust', [PointEntry::class, $member])`.
     */
    public function adjust(User $user, User $member): bool
    {
        return $this->create($user) && $this->sameInstitution($user, $member);
    }

    public function update(User $user, PointEntry $entry): bool
    {
        return false;
    }

    public function delete(User $user, PointEntry $entry): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
