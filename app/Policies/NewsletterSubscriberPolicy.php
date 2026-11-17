<?php

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;

/**
 * Newsletter addresses (platform-level personal data). Created only by the public double opt-in, never edited;
 * exporting the mailing list is a separate permission (national administrators only).
 */
class NewsletterSubscriberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:NewsletterSubscriber');
    }

    public function view(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $user->checkPermissionTo('View:NewsletterSubscriber');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NewsletterSubscriber $subscriber): bool
    {
        return false;
    }

    public function delete(User $user, NewsletterSubscriber $subscriber): bool
    {
        return $user->checkPermissionTo('Delete:NewsletterSubscriber');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:NewsletterSubscriber');
    }

    public function export(User $user): bool
    {
        return $user->checkPermissionTo('Export:NewsletterSubscriber');
    }
}
