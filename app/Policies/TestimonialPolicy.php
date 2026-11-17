<?php

namespace App\Policies;

use App\Enums\TestimonialStatus;
use App\Models\Testimonial;
use App\Models\User;

/**
 * Testimonials (platform-level, Law 18-07). Approval requires recorded consent; the private consent document is
 * visible only with ViewConsent:Testimonial (national administrators, not the media cell).
 */
class TestimonialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Testimonial');
    }

    public function view(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('View:Testimonial');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Testimonial');
    }

    public function update(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Update:Testimonial');
    }

    public function delete(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Delete:Testimonial');
    }

    public function restore(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Restore:Testimonial');
    }

    public function forceDelete(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('ForceDelete:Testimonial');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Testimonial');
    }

    public function restoreAny(User $user): bool
    {
        return $user->checkPermissionTo('RestoreAny:Testimonial');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->checkPermissionTo('ForceDeleteAny:Testimonial');
    }

    public function reorder(User $user): bool
    {
        return $user->checkPermissionTo('Update:Testimonial');
    }

    /**
     * Pending or rejected testimonials with recorded consent, not in the trash.
     */
    public function approve(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Approve:Testimonial')
            && in_array($testimonial->status, [TestimonialStatus::Pending, TestimonialStatus::Rejected], true)
            && $testimonial->hasConsent()
            && ! $testimonial->trashed();
    }

    /**
     * Rejecting is part of moderation (same permission as approving); only pending testimonials are rejected.
     */
    public function reject(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Approve:Testimonial')
            && $testimonial->status === TestimonialStatus::Pending
            && ! $testimonial->trashed();
    }

    /**
     * See and download the private consent document.
     */
    public function viewConsent(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('ViewConsent:Testimonial');
    }

    public function withdrawConsent(User $user, Testimonial $testimonial): bool
    {
        return $user->checkPermissionTo('Update:Testimonial');
    }
}
