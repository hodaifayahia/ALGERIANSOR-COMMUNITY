<?php

namespace App\Filament\Shared\Community\Concerns;

use App\Enums\ReactionType;
use App\Filament\Shared\Community\Schemas\PostForm;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\PostInteractions;
use App\Support\Community\PostService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Post card interactions shared by the feed, space and post pages (Phase 4 contract §8.1): reactions, bookmarks,
 * poll votes, pin and comment toggles, and the create / edit / delete post actions. Livewire arguments are never
 * trusted: every method re-resolves its target by UUID through the scoped query and the services authorise again.
 * Refusals become danger notifications.
 *
 * Pages that fix the space of the composer (the space page) expose it through `getSpace(): Space`.
 */
trait InteractsWithPostCards
{
    /**
     * Posts already resolved during this request (stream cards), by UUID.
     *
     * @var array<string, Post>
     */
    protected array $resolvedCardPosts = [];

    /**
     * @param  string  $target  `post` or `comment`
     */
    public function react(string $uuid, string $type, string $target = 'post'): void
    {
        $reaction = ReactionType::tryFrom($type);
        $model = $target === 'comment' ? $this->resolveCardComment($uuid) : $this->resolveCardPost($uuid, fresh: true);

        if ($reaction === null || $model === null) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));

            return;
        }

        $this->runCardInteraction(fn () => app(PostInteractions::class)->react($this->getMember(), $model, $reaction));
    }

    public function toggleBookmark(string $uuid): void
    {
        $post = $this->resolveCardPost($uuid, fresh: true);

        if ($post === null) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));

            return;
        }

        $this->runCardInteraction(function () use ($post): void {
            $saved = app(PostInteractions::class)->toggleBookmark($this->getMember(), $post);

            Notification::make()
                ->success()
                ->title($saved ? __('posts.notifications.saved') : __('posts.notifications.unsaved'))
                ->send();
        });
    }

    /**
     * @param  array<int|string, mixed>  $optionIds
     */
    public function vote(string $uuid, array $optionIds): void
    {
        $post = $this->resolveCardPost($uuid, fresh: true);

        if ($post === null) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));

            return;
        }

        $ids = array_values(array_map(intval(...), array_filter(Arr::flatten($optionIds), is_numeric(...))));

        $this->runCardInteraction(function () use ($post, $ids): void {
            app(PostInteractions::class)->vote($this->getMember(), $post, $ids);

            Notification::make()->success()->title(__('posts.notifications.voted'))->send();
        });
    }

    public function togglePin(string $uuid): void
    {
        $post = $this->resolveCardPost($uuid, fresh: true);

        if ($post === null) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));

            return;
        }

        $this->runCardInteraction(function () use ($post): void {
            $service = app(PostService::class);
            $pinned = ! $post->isPinned();

            $pinned ? $service->pin($this->getMember(), $post) : $service->unpin($this->getMember(), $post);

            Notification::make()
                ->success()
                ->title($pinned ? __('posts.notifications.pinned') : __('posts.notifications.unpinned'))
                ->send();
        });
    }

    public function toggleComments(string $uuid): void
    {
        $post = $this->resolveCardPost($uuid, fresh: true);

        if ($post === null) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));

            return;
        }

        $this->runCardInteraction(function () use ($post): void {
            $service = app(PostService::class);
            $closing = ! $post->commentsClosed();

            $closing ? $service->closeComments($this->getMember(), $post) : $service->openComments($this->getMember(), $post);

            Notification::make()
                ->success()
                ->title($closing ? __('posts.notifications.comments_closed') : __('posts.notifications.comments_opened'))
                ->send();
        });
    }

    public function createPostAction(): Action
    {
        return CreateAction::make('createPost')
            ->model(Post::class)
            ->label(__('posts.actions.create'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->modalHeading(__('posts.composer.heading'))
            ->modalSubmitActionLabel(__('posts.actions.publish'))
            ->createAnother(false)
            ->successNotificationTitle(__('posts.notifications.created'))
            ->visible(fn (): bool => $this->composerSpace() !== null
                ? $this->getMember()->can('post', $this->composerSpace())
                : PostForm::postableSpaceOptions($this->getMember()) !== [])
            ->schema(fn (): array => PostForm::components($this->getMember(), $this->composerSpace()))
            ->using(function (array $data): Post {
                $member = $this->getMember();
                $space = $this->composerSpace() ?? PostForm::postableSpace($member, $data['space'] ?? null);

                if ($space === null) {
                    $this->refuseAction(__('community.errors.not_allowed'));
                }

                return $this->callPostService(fn (): Post => app(PostService::class)->create($member, $space, $this->postData($data)));
            })
            ->after(function (): void {
                if (method_exists($this, 'showNewPosts')) { // @phpstan-ignore function.alreadyNarrowedType (pages without a stream)
                    $this->showNewPosts();
                }
            });
    }

    public function editPostAction(): Action
    {
        return EditAction::make('editPost')
            ->label(__('posts.actions.edit'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->link()
            ->modalHeading(__('posts.composer.edit_heading'))
            ->successNotificationTitle(__('posts.notifications.updated'))
            ->record(fn (array $arguments): ?Post => $this->resolveCardPost((string) ($arguments['post'] ?? '')))
            ->authorize(fn (?Model $record): bool => $record instanceof Post && $this->getMember()->can('update', $record))
            ->fillForm(fn (Post $record): array => [
                'title' => $record->title,
                'body' => $record->body,
                'link_url' => $record->link_url,
                'poll_options' => $record->pollOptions->pluck('label')->all(),
                'poll_allows_multiple' => $record->poll_allows_multiple,
                'poll_closes_at' => $record->poll_closes_at,
            ])
            ->schema(fn (?Model $record): array => $record instanceof Post ? PostForm::components($this->getMember(), null, $record) : [])
            ->using(fn (Post $record, array $data): Post => $this->callPostService(
                fn (): Post => app(PostService::class)->update($this->getMember(), $record, $this->postData($data)),
            ))
            ->after(fn () => $this->forgetCardPosts());
    }

    public function deletePostAction(): Action
    {
        return Action::make('deletePost')
            ->label(__('posts.actions.delete'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(__('posts.actions.delete_heading'))
            ->modalDescription(__('posts.actions.delete_description'))
            ->record(fn (array $arguments): ?Post => $this->resolveCardPost((string) ($arguments['post'] ?? '')))
            ->authorize(fn (?Model $record): bool => $record instanceof Post && $this->getMember()->can('delete', $record))
            ->action(function (Post $record): void {
                $this->callPostService(fn () => app(PostService::class)->delete($this->getMember(), $record));

                Notification::make()->success()->title(__('posts.notifications.deleted'))->send();
                $this->forgetCardPosts();
                $this->afterPostDeleted($record);
            });
    }

    /**
     * Hook for pages showing a single post (the post page redirects away).
     */
    protected function afterPostDeleted(Post $post): void {}

    /**
     * The space the composer publishes in: the page's space when it has one, else chosen in the form.
     */
    protected function composerSpace(): ?Space
    {
        if (method_exists($this, 'getSpace')) {
            $space = $this->getSpace();

            return $space instanceof Space ? $space : null;
        }

        return null;
    }

    /**
     * Seeds the per-request cache with the posts of the stream (their policies then need no extra query).
     *
     * @param  iterable<Post>  $posts
     */
    protected function rememberCardPosts(iterable $posts): void
    {
        foreach ($posts as $post) {
            $this->resolvedCardPosts[$post->uuid] = $post;
        }
    }

    protected function forgetCardPosts(): void
    {
        $this->resolvedCardPosts = [];

        if (property_exists($this, 'postStreamCache')) { // @phpstan-ignore function.alreadyNarrowedType (pages without a stream)
            $this->postStreamCache = null;
        }
    }

    /**
     * A post the member can view, by UUID through the scoped query (null otherwise).
     */
    protected function resolveCardPost(string $uuid, bool $fresh = false): ?Post
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        if (! $fresh && isset($this->resolvedCardPosts[$uuid])) {
            return $this->resolvedCardPosts[$uuid];
        }

        $post = Post::query()->with(['space', 'author', 'pollOptions', 'media'])->where('uuid', $uuid)->first();

        if ($post === null || ! $this->getMember()->can('view', $post)) {
            return null;
        }

        return $this->resolvedCardPosts[$uuid] = $post;
    }

    /**
     * A comment the member can view, by UUID through the scoped query (null otherwise).
     */
    protected function resolveCardComment(string $uuid): ?Comment
    {
        if (! Str::isUuid($uuid)) {
            return null;
        }

        $comment = Comment::query()->with('post.space', 'post.author')->where('uuid', $uuid)->first();

        return $comment !== null && $this->getMember()->can('view', $comment) ? $comment : null;
    }

    /**
     * The service fields of the form state.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function postData(array $data): array
    {
        $data = Arr::only($data, ['type', 'title', 'body', 'link_url', 'poll_options', 'poll_allows_multiple', 'poll_closes_at']);

        if (isset($data['poll_options']) && is_array($data['poll_options'])) {
            $data['poll_options'] = array_values($data['poll_options']);
        }

        return $data;
    }

    /**
     * Runs a service call of an action: refusals become a danger notification and halt the action.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    protected function callPostService(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (CommunityException $exception) {
            $this->refuseAction($exception->getMessage());
        } catch (AuthorizationException) {
            $this->refuseAction(__('community.errors.not_allowed'));
        } catch (ValidationException $exception) {
            $this->refuseAction((string) collect($exception->errors())->flatten()->first());
        }
    }

    /**
     * Shows the refusal and stops the mounted action (its modal stays open).
     */
    protected function refuseAction(string $message): never
    {
        $this->notifyCardRefusal($message);

        throw new Halt;
    }

    /**
     * Runs a card interaction: refusals become a danger notification.
     */
    protected function runCardInteraction(Closure $callback): void
    {
        try {
            $callback();
        } catch (CommunityException $exception) {
            $this->notifyCardRefusal($exception->getMessage());
        } catch (AuthorizationException) {
            $this->notifyCardRefusal(__('community.errors.not_allowed'));
        }

        $this->forgetCardPosts();
    }

    protected function notifyCardRefusal(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    abstract protected function getMember(): User;
}
