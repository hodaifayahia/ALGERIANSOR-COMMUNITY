<?php

namespace App\Support\Community;

use App\Enums\PostType;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Community\BestAnswerChosen;
use App\Notifications\Community\NewCommentOnPost;
use App\Notifications\Community\NewReplyToComment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Comments, replies and best answers (Phase 4 contract §6, ADR P4-E, P4-J). Comments live on two levels: a reply to
 * a reply is attached to its top-level comment (Comment::booted()). Writes are authorised for the actor, run in a
 * transaction and store text only through CommunityContent::prepare().
 *
 * Notifications go once per recipient, in the order of precedence mention > reply to your comment > comment on your
 * post, never to the actor; edits notify only newly added mentions.
 */
final class CommentService
{
    public function __construct(
        private readonly CommunityContent $content,
        private readonly MentionNotifier $mentions,
        private readonly CommunityRateLimits $rateLimits,
    ) {}

    /**
     * @throws ValidationException when the text is empty, too long or contains a banned word (field `body`)
     * @throws CommunityException when the parent belongs to another post or the rate limit is reached
     */
    public function create(User $author, Post $post, string $html, ?Comment $parent = null): Comment
    {
        if ($parent !== null) {
            if ((int) $parent->post_id !== (int) $post->getKey() || $parent->trashed()) {
                throw CommunityException::because('not_allowed');
            }

            $parent->setRelation('post', $post);
            Gate::forUser($author)->authorize('reply', $parent);
        } else {
            Gate::forUser($author)->authorize('comment', $post);
        }

        $space = $post->space;

        if ($space === null) {
            throw CommunityException::because('not_allowed');
        }

        $prepared = $this->content->prepare($html, 'body', $this->maxLength(), $space);
        $this->assertNotEmpty($prepared);
        $this->rateLimits->hit('comments', $author);

        $comment = DB::transaction(function () use ($author, $post, $parent, $prepared): Comment {
            $comment = new Comment([
                'post_id' => $post->getKey(),
                'user_id' => $author->getKey(),
                'parent_id' => $parent?->getKey(),
                'body' => $prepared->html,
            ]);
            $comment->save();

            $comment->setRelation('post', $post);
            $comment->setRelation('author', $author);

            $this->notifyParticipants($comment, $author, $post, $parent);

            return $comment;
        });

        return $comment;
    }

    /**
     * @throws ValidationException when the text is empty, too long or contains a banned word (field `body`)
     */
    public function update(User $author, Comment $comment, string $html): Comment
    {
        Gate::forUser($author)->authorize('update', $comment);

        $space = $comment->post?->space;

        if ($space === null) {
            throw CommunityException::because('not_allowed');
        }

        $prepared = $this->content->prepare($html, 'body', $this->maxLength(), $space);
        $this->assertNotEmpty($prepared);

        return DB::transaction(function () use ($author, $comment, $prepared): Comment {
            $previousIds = $this->mentions->mentionedUserIds($comment);

            if ($prepared->html === $comment->body) {
                return $comment;
            }

            $comment->forceFill([
                'body' => $prepared->html,
                'edited_at' => now(),
            ])->save();

            $this->mentions->notify($comment, $author, $previousIds);

            return $comment;
        });
    }

    /**
     * Soft-deletes the comment with its replies; a deleted best answer is no longer the best answer.
     */
    public function delete(User $actor, Comment $comment): void
    {
        Gate::forUser($actor)->authorize('delete', $comment);

        DB::transaction(function () use ($comment): void {
            if ($comment->isBestAnswer()) {
                $comment->forceFill(['best_answer_at' => null])->save();
            }

            if (! $comment->isReply()) {
                Comment::withoutInstitutionScope()
                    ->where('parent_id', $comment->getKey())
                    ->get()
                    ->each(fn (Comment $reply): ?bool => $reply->delete());
            }

            $comment->delete();
        });
    }

    /**
     * A visible top-level comment of a question; replaces the previous best answer and notifies the comment's author.
     *
     * @throws CommunityException when the comment is a reply, hidden, or not on a question
     */
    public function markBestAnswer(User $actor, Comment $comment): void
    {
        $post = $comment->post;

        if ($post === null) {
            throw CommunityException::because('not_allowed');
        }

        Gate::forUser($actor)->authorize('chooseBestAnswer', $post);

        if ($post->type !== PostType::Question || $comment->isReply() || $comment->isHidden() || $comment->trashed()) {
            throw CommunityException::because('not_allowed');
        }

        if ($comment->isBestAnswer()) {
            return;
        }

        DB::transaction(function () use ($actor, $comment, $post): void {
            Comment::withoutInstitutionScope()
                ->where('post_id', $post->getKey())
                ->whereNotNull('best_answer_at')
                ->update(['best_answer_at' => null]);

            $comment->forceFill(['best_answer_at' => now()])->save();

            $author = $comment->author;

            if ($author !== null && ! $author->is($actor)) {
                $author->notify(new BestAnswerChosen($comment, $actor));
            }
        });
    }

    public function clearBestAnswer(User $actor, Post $post): void
    {
        Gate::forUser($actor)->authorize('chooseBestAnswer', $post);

        // Saved one by one (not a mass update) so the recognition observer reverses the best-answer points.
        Comment::withoutInstitutionScope()
            ->where('post_id', $post->getKey())
            ->whereNotNull('best_answer_at')
            ->get()
            ->each(fn (Comment $comment): bool => $comment->forceFill(['best_answer_at' => null])->save());
    }

    /**
     * Mentions first, then the author of the comment replied to, then the post's author: one notification each.
     */
    private function notifyParticipants(Comment $comment, User $actor, Post $post, ?Comment $parent): void
    {
        $notified = $this->mentions->notify($comment, $actor);
        $notified[] = (int) $actor->getKey();

        if ($parent !== null) {
            $parentAuthor = $parent->author;

            if ($parentAuthor !== null && ! in_array((int) $parentAuthor->getKey(), $notified, true)) {
                $parentAuthor->notify(new NewReplyToComment($comment, $actor));
                $notified[] = (int) $parentAuthor->getKey();
            }
        }

        $postAuthor = $post->author;

        if ($postAuthor !== null && ! in_array((int) $postAuthor->getKey(), $notified, true)) {
            $postAuthor->notify(new NewCommentOnPost($comment, $actor));
        }
    }

    private function assertNotEmpty(PreparedContent $prepared): void
    {
        if (trim($prepared->plainText) === '') {
            throw ValidationException::withMessages([
                'body' => __('comments.errors.empty'),
            ]);
        }
    }

    private function maxLength(): int
    {
        return (int) config('asr.community.comment_body_max', 3000);
    }
}
