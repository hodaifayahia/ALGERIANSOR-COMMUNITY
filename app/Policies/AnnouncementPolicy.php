<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Campus\CampusParticipation;
use App\Support\Community\CommunityAccess;

/**
 * Announcements (Phases 5-6 contract §5.3, ADR P56-I). Administrators act through the `communication` permissions on
 * their institution (national announcements: national administrators only); teachers who moderate at least one space
 * write announcements to their spaces and manage their own; members read the active announcements targeting them.
 */
class AnnouncementPolicy
{
    use ChecksInstitution;

    public function __construct(
        private readonly AnnouncementTargeting $targeting,
        private readonly CommunityAccess $community,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Announcement')
            || CampusParticipation::isTeacherParticipant($user, 'announcements');
    }

    public function view(User $user, Announcement $announcement): bool
    {
        if ($user->checkPermissionTo('View:Announcement') && ($announcement->isNational() || $this->sameInstitution($user, $announcement))) {
            return true;
        }

        if ($this->isAuthor($user, $announcement)) {
            return true;
        }

        return $user->isActive() && $this->targeting->includes($user, $announcement);
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Announcement')
            || (CampusParticipation::isTeacherParticipant($user, 'announcements')
                && $this->community->moderatedSpaceIdsQuery($user)->exists());
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return ($user->checkPermissionTo('Update:Announcement') && $this->canManageShared($user, $announcement))
            || $this->isAuthor($user, $announcement);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return ($user->checkPermissionTo('Delete:Announcement') && $this->canManageShared($user, $announcement))
            || $this->isAuthor($user, $announcement);
    }

    public function restore(User $user, Announcement $announcement): bool
    {
        return $user->checkPermissionTo('Restore:Announcement') && $this->canManageShared($user, $announcement);
    }

    public function forceDelete(User $user, Announcement $announcement): bool
    {
        return $user->checkPermissionTo('ForceDelete:Announcement') && $this->canManageShared($user, $announcement);
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Announcement');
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
     * "I have read it": members of the audience, when the announcement asks for it.
     */
    public function acknowledge(User $user, Announcement $announcement): bool
    {
        return $announcement->requires_acknowledgement && $this->targeting->includes($user, $announcement);
    }

    public function viewReadReport(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    /**
     * The author, while still an active member of the announcement's institution.
     */
    private function isAuthor(User $user, Announcement $announcement): bool
    {
        return $announcement->author_id !== null
            && $announcement->author_id === (int) $user->getKey()
            && $user->isActive()
            && $this->sameInstitution($user, $announcement);
    }
}
