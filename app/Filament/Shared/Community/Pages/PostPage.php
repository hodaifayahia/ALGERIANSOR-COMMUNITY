<?php

namespace App\Filament\Shared\Community\Pages;

use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Filament\Shared\Community\Concerns\InteractsWithModeration;
use App\Filament\Shared\Community\Concerns\InteractsWithPostCards;
use App\Filament\Shared\Community\Schemas\CommentForm;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\Community\CommentService;
use App\Support\Community\CommunityAccess;
use App\Support\Community\CommunityException;
use App\Support\Community\FeedQuery;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use LogicException;

/**
 * One post with its comments (Phase 4 contract §8.1). Abstract base of the student and teacher ViewPost pages. The
 * post is bound by UUID through the scoped query and answers 404 unless the member can view it; every request
 * re-resolves it by UUID, and every comment action re-resolves its comment by UUID among the comments of this post
 * the member can see, then the service authorises again. Owner: p4-comments.
 *
 * The thread: the best answer first, then the top-level comments in chronological order, each with its replies in
 * chronological order; every comment has the anchor `#comment-{uuid}`.
 *
 * @property-read Schema $commentForm
 */
abstract class PostPage extends Page
{
    use InteractsWithModeration;
    use InteractsWithPostCards;

    protected static ?string $slug = 'community/posts/{post}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.community.pages.post';

    #[Locked]
    public string $postUuid = '';

    /**
     * State of the new comment composer.
     *
     * @var array<string, mixed>|null
     */
    public ?array $commentData = [];

    /**
     * Upper bound of the shown top-level comments, whatever the client sends (Phase 9 contract §7.6.1).
     */
    public const int COMMENTS_MAX = 500;

    /**
     * Newest top-level comments shown (0 = the configured page size); clamped by commentsLimit().
     */
    public int $commentsLimit = 0;

    /**
     * The post of this request (resolved once per request, never part of the Livewire state).
     */
    protected ?Post $resolvedPost = null;

    /**
     * The comments of this request the member can see, keyed by UUID.
     *
     * @var Collection<string, Comment>|null
     */
    protected ?Collection $visibleComments = null;

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && app(CommunityAccess::class)->canParticipate($user);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'community.post';
    }

    public function mount(Post $post): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $post), 404);

        $this->postUuid = $post->uuid;
        $this->commentForm->fill();
    }

    public function getTitle(): string|Htmlable
    {
        $post = $this->getPost();

        return filled($post->title) ? (string) $post->title : __('community.nav.post');
    }

    /**
     * The post, resolved again by UUID through the scoped query and authorised (404 otherwise).
     */
    public function getPost(): Post
    {
        if ($this->resolvedPost !== null) {
            return $this->resolvedPost;
        }

        $post = Post::query()->with(['space', 'author'])->where('uuid', $this->postUuid)->first();

        abort_if($post === null || ! $this->getMember()->can('view', $post), 404);

        return $this->resolvedPost = $post;
    }

    public function commentForm(Schema $schema): Schema
    {
        $space = $this->getPost()->space;

        return $schema
            ->statePath('commentData')
            ->components($space === null ? [] : [CommentForm::editor($space)]);
    }

    /**
     * Posts a top-level comment from the composer.
     */
    public function addComment(): void
    {
        $post = $this->getPost();
        $member = $this->getMember();

        abort_unless($member->can('comment', $post), 403);

        $data = $this->commentForm->getState();

        try {
            $comment = app(CommentService::class)->create($member, $post, (string) ($data['body'] ?? ''));
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'commentData.body' => $exception->errors()['body'] ?? [$exception->getMessage()],
            ]);
        } catch (CommunityException $exception) {
            $this->notifyRefusal($exception);

            return;
        }

        $this->commentForm->fill();
        $this->visibleComments = null;

        Notification::make()
            ->success()
            ->title(__('comments.notifications_ui.created'))
            ->send();

        $this->dispatch('community-comment-created', uuid: $comment->uuid);
    }

    public function replyAction(): Action
    {
        return Action::make('reply')
            ->label(__('comments.actions.reply'))
            ->icon(Heroicon::OutlinedChatBubbleOvalLeft)
            ->link()
            ->size('sm')
            ->color('gray')
            ->visible(fn (array $arguments): bool => $this->commentAllows('reply', $arguments))
            ->modalHeading(__('comments.actions.reply_heading'))
            ->modalSubmitActionLabel(__('comments.actions.send'))
            ->modalWidth('2xl')
            ->schema(fn (): array => $this->editorSchema())
            ->action(function (array $data, array $arguments, Action $action): void {
                $parent = $this->resolveComment($arguments);

                $this->runOrHalt($action, fn () => app(CommentService::class)
                    ->create($this->getMember(), $this->getPost(), (string) ($data['body'] ?? ''), $parent));

                Notification::make()->success()->title(__('comments.notifications_ui.replied'))->send();
            });
    }

    public function editCommentAction(): Action
    {
        return Action::make('editComment')
            ->label(__('comments.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (array $arguments): bool => $this->commentAllows('update', $arguments))
            ->modalHeading(__('comments.actions.edit_heading'))
            ->modalSubmitActionLabel(__('comments.actions.save'))
            ->modalWidth('2xl')
            ->fillForm(fn (array $arguments): array => ['body' => $this->resolveComment($arguments)->body])
            ->schema(fn (): array => $this->editorSchema())
            ->action(function (array $data, array $arguments, Action $action): void {
                $comment = $this->resolveComment($arguments);

                $this->runOrHalt($action, fn () => app(CommentService::class)
                    ->update($this->getMember(), $comment, (string) ($data['body'] ?? '')));

                Notification::make()->success()->title(__('comments.notifications_ui.updated'))->send();
            });
    }

    public function deleteCommentAction(): Action
    {
        return Action::make('deleteComment')
            ->label(__('comments.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (array $arguments): bool => $this->commentAllows('delete', $arguments))
            ->requiresConfirmation()
            ->modalHeading(__('comments.actions.delete_heading'))
            ->modalDescription(__('comments.actions.delete_description'))
            ->action(function (array $arguments, Action $action): void {
                $comment = $this->resolveComment($arguments);

                $this->runOrHalt($action, fn () => app(CommentService::class)->delete($this->getMember(), $comment));

                Notification::make()->success()->title(__('comments.notifications_ui.deleted'))->send();
            });
    }

    public function markBestAnswerAction(): Action
    {
        return Action::make('markBestAnswer')
            ->label(__('comments.actions.mark_best'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (array $arguments): bool => $this->canChooseBestAnswer($arguments, chosen: false))
            ->action(function (array $arguments, Action $action): void {
                $comment = $this->resolveComment($arguments);

                $this->runOrHalt($action, fn () => app(CommentService::class)->markBestAnswer($this->getMember(), $comment));

                Notification::make()->success()->title(__('comments.notifications_ui.best_marked'))->send();
            });
    }

    public function clearBestAnswerAction(): Action
    {
        return Action::make('clearBestAnswer')
            ->label(__('comments.actions.clear_best'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (array $arguments): bool => $this->canChooseBestAnswer($arguments, chosen: true))
            ->requiresConfirmation()
            ->modalHeading(__('comments.actions.clear_best_heading'))
            ->action(function (array $arguments, Action $action): void {
                $this->resolveComment($arguments);

                $this->runOrHalt($action, fn () => app(CommentService::class)->clearBestAnswer($this->getMember(), $this->getPost()));

                Notification::make()->success()->title(__('comments.notifications_ui.best_cleared'))->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $post = $this->getPost();
        $member = $this->getMember();
        $comments = $this->visibleComments();

        $bestAnswer = $comments->first(fn (Comment $comment): bool => $comment->isBestAnswer() && ! $comment->isReply());
        $replies = $comments->filter(fn (Comment $comment): bool => $comment->isReply())->groupBy('parent_id');
        $topLevel = $comments
            ->reject(fn (Comment $comment): bool => $comment->isReply())
            ->reject(fn (Comment $comment): bool => $bestAnswer !== null && $comment->is($bestAnswer))
            ->values();
        $limit = $this->commentsLimit();
        $shown = $topLevel->slice(max(0, $topLevel->count() - $limit))
            ->each(fn (Comment $comment) => $comment->setRelation('replies', $replies->get($comment->getKey(), new Collection)->values()))
            ->values();
        $bestAnswer?->setRelation('replies', $replies->get($bestAnswer->getKey(), new Collection)->values());

        return [
            'post' => $this->cardPost($post, $member),
            'bestAnswer' => $bestAnswer,
            'comments' => $shown,
            'earlierCount' => $topLevel->count() - $shown->count(),
            'canLoadMore' => $limit < self::COMMENTS_MAX,
            'commentsCount' => $comments->count(),
            'canComment' => $member->can('comment', $post),
            'composerNotice' => $this->composerNotice($post, $member),
            'reactionTypes' => ReactionType::cases(),
        ];
    }

    public function loadMoreComments(): void
    {
        $this->commentsLimit = min($this->commentsLimit() + $this->commentsPageSize(), self::COMMENTS_MAX);
    }

    /**
     * The number of newest top-level comments shown, clamped to [page size, COMMENTS_MAX].
     */
    public function commentsLimit(): int
    {
        return min(max($this->commentsLimit, $this->commentsPageSize()), self::COMMENTS_MAX);
    }

    protected function commentsPageSize(): int
    {
        return min(max(1, (int) config('asr.community.comments_per_page', 20)), self::COMMENTS_MAX);
    }

    /**
     * Every comment of the post the member can see (hidden ones only for their author and the space's moderators),
     * oldest first, with authors, reaction counts per type and the member's own reaction. One query per request.
     *
     * @return Collection<string, Comment>
     */
    protected function visibleComments(): Collection
    {
        if ($this->visibleComments !== null) {
            return $this->visibleComments;
        }

        $post = $this->getPost();
        $member = $this->getMember();
        $space = $post->space;
        $moderates = $space !== null && $member->can('moderate', $space);

        $counts = [];

        foreach (ReactionType::cases() as $type) {
            $counts['reactions as '.$type->value.'_reactions_count'] = fn (Builder $query): Builder => $query->where('type', $type->value);
        }

        $comments = Comment::query()
            ->where('post_id', $post->getKey())
            ->with([
                'author.media',
                'reactions' => fn (MorphMany $query): MorphMany => $query->where('user_id', $member->getKey()),
            ])
            ->withCount($counts)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->filter(fn (Comment $comment): bool => ! $comment->isHidden()
                || $moderates
                || (int) $comment->user_id === (int) $member->getKey())
            ->each(fn (Comment $comment) => $comment->setRelation('post', $post));

        return $this->visibleComments = $comments->keyBy('uuid');
    }

    /**
     * A comment of this post the member can see, by the UUID of the action arguments (404 otherwise).
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function resolveComment(array $arguments): Comment
    {
        $comment = $this->findComment($arguments);

        abort_if($comment === null, 404);

        return $comment;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function findComment(array $arguments): ?Comment
    {
        $uuid = $arguments['comment'] ?? null;

        return is_string($uuid) ? $this->visibleComments()->get($uuid) : null;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function commentAllows(string $ability, array $arguments): bool
    {
        $comment = $this->findComment($arguments);

        return $comment !== null && $this->getMember()->can($ability, $comment);
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function canChooseBestAnswer(array $arguments, bool $chosen): bool
    {
        $comment = $this->findComment($arguments);
        $post = $this->getPost();

        return $comment !== null
            && $post->type === PostType::Question
            && ! $comment->isReply()
            && ! $comment->isHidden()
            && $comment->isBestAnswer() === $chosen
            && $this->getMember()->can('chooseBestAnswer', $post);
    }

    /**
     * @return list<RichEditor>
     */
    protected function editorSchema(): array
    {
        $space = $this->getPost()->space;

        return $space === null ? [] : [CommentForm::editor($space)];
    }

    /**
     * Runs a service call; refusals and validation errors become a danger notification and keep the modal open.
     */
    protected function runOrHalt(Action $action, Closure $callback): void
    {
        try {
            $callback();
        } catch (CommunityException $exception) {
            $this->notifyRefusal($exception);
            $action->halt();
        } catch (ValidationException $exception) {
            Notification::make()->danger()->title(collect($exception->errors())->flatten()->first() ?? $exception->getMessage())->send();
            $action->halt();
        }

        $this->visibleComments = null;
    }

    protected function notifyRefusal(CommunityException $exception): void
    {
        Notification::make()
            ->danger()
            ->title($exception->getMessage())
            ->send();
    }

    /**
     * Why the composer is not shown, when the member can see the post but not comment.
     */
    protected function composerNotice(Post $post, User $member): ?string
    {
        if ($post->isHidden() || $member->can('comment', $post)) {
            return null;
        }

        $space = $post->space;
        $access = app(CommunityAccess::class);

        return match (true) {
            $post->commentsClosed() => __('community.errors.comments_closed'),
            $space !== null && $access->isMuted($member, $space) => __('community.errors.muted'),
            $space !== null && ! $access->isActiveMember($member, $space) => __('community.errors.not_member'),
            default => null,
        };
    }

    /**
     * The post with the card data of the feed (author, space, attachments, poll, reactions, bookmark).
     */
    protected function cardPost(Post $post, User $member): Post
    {
        return app(FeedQuery::class)
            ->withCardData(Post::query()->whereKey($post->getKey()), $member)
            ->first() ?? $post;
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The community needs a signed-in member.');
        }

        return $user;
    }
}
