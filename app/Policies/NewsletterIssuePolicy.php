<?php

namespace App\Policies;

use App\Enums\NewsletterIssueStatus;
use App\Models\NewsletterIssue;
use App\Models\User;
use App\Support\Campus\CampusParticipation;

/**
 * Newsletter issues (Phase 8 contract §5.2, ADR P8-G): administrators only (the media cell holds no newsletter
 * permission, Law 18-07). Drafts are edited and deleted; an issue is sent once while the `newsletter` module is on.
 */
class NewsletterIssuePolicy
{
    public const string FEATURE = 'newsletter';

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:NewsletterIssue');
    }

    public function view(User $user, NewsletterIssue $issue): bool
    {
        return $user->checkPermissionTo('View:NewsletterIssue');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:NewsletterIssue');
    }

    public function update(User $user, NewsletterIssue $issue): bool
    {
        return $user->checkPermissionTo('Update:NewsletterIssue') && $issue->status === NewsletterIssueStatus::Draft;
    }

    public function delete(User $user, NewsletterIssue $issue): bool
    {
        return $user->checkPermissionTo('Delete:NewsletterIssue') && $issue->status === NewsletterIssueStatus::Draft;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function send(User $user, NewsletterIssue $issue): bool
    {
        return $user->checkPermissionTo('Send:NewsletterIssue')
            && $issue->canBeSent()
            && CampusParticipation::featureOn(self::FEATURE);
    }

    public function sendTest(User $user, NewsletterIssue $issue): bool
    {
        return $user->checkPermissionTo('Send:NewsletterIssue') && $issue->canBeSent();
    }
}
