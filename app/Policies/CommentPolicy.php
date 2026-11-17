<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;

/**
 * Community comments (Phase 4 contract §5.2): visibility follows the post, hidden comments are seen only by their
 * author and the space's moderators.
 */
class CommentPolicy
{
    use ChecksInstitution;

    public function __construct(
        private readonly PostPolicy $posts,
        private readonly SpacePolicy $spaces,
    ) {}

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('Moderate:Post');
    }

    public function view(User $user, Comment $comment): bool
    {
        $post = $comment->post;

        if ($post === null || ! $this->posts->view($user, $post)) {
            return false;
        }

        return ! $comment->isHidden()
            || $this->isAuthor($user, $comment)
            || $this->moderatesSpace($user, $comment)
            || ($user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $comment));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Comment $comment): bool
    {
        $space = $comment->post?->space;

        return $this->isAuthor($user, $comment)
            && ! $comment->isHidden()
            && $space !== null
            && $this->spaces->post($user, $space);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return ($this->isAuthor($user, $comment) && $this->sameInstitution($user, $comment))
            || $this->moderatesSpace($user, $comment)
            || ($user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $comment));
    }

    public function restore(User $user, Comment $comment): bool
    {
        return $user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $comment);
    }

    public function forceDelete(User $user, Comment $comment): bool
    {
        return false;
    }

    public function reply(User $user, Comment $comment): bool
    {
        $post = $comment->post;

        return $post !== null && $this->posts->comment($user, $post) && ! $comment->isHidden();
    }

    public function react(User $user, Comment $comment): bool
    {
        $post = $comment->post;

        return $post !== null && $this->posts->react($user, $post) && ! $comment->isHidden();
    }

    public function report(User $user, Comment $comment): bool
    {
        return $this->view($user, $comment) && ! $this->isAuthor($user, $comment);
    }

    public function hide(User $user, Comment $comment): bool
    {
        return $this->moderatesSpace($user, $comment)
            || ($user->checkPermissionTo('Moderate:Post') && $this->sameInstitution($user, $comment));
    }

    public function unhide(User $user, Comment $comment): bool
    {
        return $this->hide($user, $comment);
    }

    protected function isAuthor(User $user, Comment $comment): bool
    {
        return (int) $comment->user_id === (int) $user->getKey();
    }

    protected function moderatesSpace(User $user, Comment $comment): bool
    {
        $space = $comment->post?->space;

        return $space !== null && $this->spaces->moderate($user, $space);
    }
}
