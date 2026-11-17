<?php

namespace App\Policies;

use App\Models\ContentReport;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * The community reports queue (Phase 4 contract §5.2): administrators of the report's institution. Reports are filed
 * through ReportService (PostPolicy/CommentPolicy::report), never created or edited here.
 */
class ContentReportPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:ContentReport');
    }

    public function view(User $user, ContentReport $report): bool
    {
        return $user->checkPermissionTo('View:ContentReport') && $this->sameInstitution($user, $report);
    }

    public function resolve(User $user, ContentReport $report): bool
    {
        return $user->checkPermissionTo('Resolve:ContentReport') && $this->sameInstitution($user, $report);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ContentReport $report): bool
    {
        return false;
    }

    public function delete(User $user, ContentReport $report): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, ContentReport $report): bool
    {
        return false;
    }

    public function forceDelete(User $user, ContentReport $report): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
