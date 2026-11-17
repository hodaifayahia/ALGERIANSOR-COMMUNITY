<?php

namespace App\Policies;

use App\Enums\PostType;
use App\Enums\Role;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Community\CommunityAccess;

/**
 * Community posts (Phase 4 contract §5.2). FeedQuery applies the same visibility rule as view() (a test compares
 * both). Invisible posts answer 404 (ADR P4-N): other institutions, spaces the member cannot read, trashed spaces,
 * soft-deleted authors, and hidden posts for anyone but their author and the space's moderators.
 */
class PostPolicy
{
    use ChecksInstitution;

    public function __construct(
        private readonly CommunityAccess $access,
        private readonly SpacePolicy $spaces,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('Moderate:Post');
    }

    public function view(User $user, Post $post): bool
    {
        if (! $this->sameInstitution($user, $post)) {
            return false;
        }

        if ($user->checkPermissionTo('Moderate:Post')) {
            return true;
        }

        $space = $post->space;

        if ($space === null || $post->author === null || ! $this->spaces->viewPosts($user, $space)) {
            return false;
        }

        return ! $post->isHidden() || $this->isAuthor($user, $post) || $this->access->isModerator($user, $space);
    }

    /**
     * Opening the composer at all (the space and type are checked by createIn()).
     */
    public function create(User $user): bool
    {
        return $this->access->canParticipate($user);
    }

    /**
     * Reflections are for teachers; polls for teachers or the space's owner and moderators (ADR P4-M).
     */
    public function createIn(User $user, Space $space, PostType $type): bool
    {
        if (! $this->spaces->post($user, $space)) {
            return false;
        }

        return match ($type) {
            PostType::Reflection => $user->primaryRole() === Role::Teacher,
            PostType::Poll => $user->primaryRole() === Role::Teacher || $this->access->isModerator($user, $space),
            default => true,
        };
    }

    public function update(User $user, Post $post): bool
    {
        $space = $post->space;

        return $this->isAuthor($user, $post)
            && $space !== null
            && $this->spaces->post($user, $space)
            && ! $post->isHidden();
    }

    public function delete(User $user, Post $post): bool
    {
        if (! $this->sameInstitution($user, $post)) {
            return false;
        }

        return $this->isAuthor($user, $post)
            || $this->moderatesSpace($user, $post)
            || $user->checkPermissionTo('Moderate:Post');
    }

    public function restore(User $user, Post $post): bool
    {
        return $user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $post);
    }

    public function forceDelete(User $user, Post $post): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('Moderate:Post');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function react(User $user, Post $post): bool
    {
        return $this->view($user, $post)
            && $post->space !== null
            && $this->access->isActiveMember($user, $post->space)
            && ! $post->isHidden();
    }

    public function comment(User $user, Post $post): bool
    {
        return $this->view($user, $post)
            && $post->space !== null
            && $this->spaces->post($user, $post->space)
            && ! $post->commentsClosed()
            && ! $post->isHidden();
    }

    public function vote(User $user, Post $post): bool
    {
        return $post->type === PostType::Poll
            && $this->view($user, $post)
            && $post->space !== null
            && $this->access->isActiveMember($user, $post->space)
            && $post->pollIsOpen();
    }

    public function bookmark(User $user, Post $post): bool
    {
        return $this->view($user, $post);
    }

    public function report(User $user, Post $post): bool
    {
        return $this->view($user, $post) && ! $this->isAuthor($user, $post);
    }

    /**
     * Pin / unpin and close / reopen comments: the space's owner and moderators.
     */
    public function pin(User $user, Post $post): bool
    {
        return $this->moderatesSpace($user, $post);
    }

    public function hide(User $user, Post $post): bool
    {
        return $this->moderatesSpace($user, $post)
            || ($user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $post));
    }

    public function unhide(User $user, Post $post): bool
    {
        return $this->hide($user, $post);
    }

    public function chooseBestAnswer(User $user, Post $post): bool
    {
        return $post->type === PostType::Question
            && $this->view($user, $post)
            && ($this->isAuthor($user, $post) || $this->moderatesSpace($user, $post));
    }

    protected function isAuthor(User $user, Post $post): bool
    {
        return (int) $post->user_id === (int) $user->getKey();
    }

    protected function moderatesSpace(User $user, Post $post): bool
    {
        $space = $post->space;

        return $space !== null && $this->spaces->moderate($user, $space);
    }
}
