<?php

namespace App\Filament\Shared\Community\Concerns;

use App\Enums\ReportReason;
use App\Filament\Shared\Community\Pages\PostPage;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\CommunityUrls;
use App\Support\Community\ModerationService;
use App\Support\Community\ReportService;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Inline moderation on the member pages (Phase 4 contract Â§8.1, Â§10): report, hide, unhide and remove, with the
 * arguments `['type' => 'post'|'comment', 'id' => uuid]`. Owner: p4-moderation.
 *
 * Arguments come from the browser and are never trusted: every action re-resolves its target by UUID through the
 * scoped query, requires the member to see it (`view`), and the services authorise again. The partials prime
 * `moderationArguments()` with the models already loaded by the page, so rendering the menu costs no query.
 */
trait InteractsWithModeration
{
    /**
     * Targets already resolved in this request, by `type:uuid`.
     *
     * @var array<string, Post|Comment>
     */
    protected array $moderationTargets = [];

    /**
     * The action arguments of a post or a comment (used by the moderation-menu and hidden-notice partials).
     *
     * @return array{type: string, id: string}
     */
    public function moderationArguments(Post|Comment $target): array
    {
        $type = $target instanceof Comment ? 'comment' : 'post';
        $this->moderationTargets[$type.':'.$target->uuid] = $target;

        return ['type' => $type, 'id' => $target->uuid];
    }

    public function reportAction(): Action
    {
        return Action::make('report')
            ->label(__('moderation.actions.report.label'))
            ->icon(Heroicon::OutlinedFlag)
            ->color('gray')
            ->visible($this->moderationVisibility(fn (User $user, Post|Comment $target): bool => $user->can('report', $target)))
            ->modalHeading(fn (array $arguments): string => __(($arguments['type'] ?? null) === 'comment'
                ? 'moderation.actions.report.heading_comment'
                : 'moderation.actions.report.heading_post'))
            ->modalDescription(__('moderation.actions.report.description'))
            ->modalIcon(Heroicon::OutlinedFlag)
            ->modalSubmitActionLabel(__('moderation.actions.report.submit'))
            ->modalWidth('lg')
            ->schema([
                Radio::make('reason')
                    ->label(__('models.attributes.reason'))
                    ->options(ReportReason::class)
                    ->required(),
                Textarea::make('details')
                    ->label(__('moderation.actions.report.details'))
                    ->helperText(__('moderation.actions.report.details_help'))
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(function (array $data, array $arguments): void {
                $reason = $data['reason'] instanceof ReportReason ? $data['reason'] : ReportReason::tryFrom((string) ($data['reason'] ?? ''));

                if ($reason === null) {
                    return;
                }

                $this->runModeration($arguments, function (User $user, Post|Comment $target) use ($reason, $data): void {
                    app(ReportService::class)->report($user, $target, $reason, is_string($data['details'] ?? null) ? $data['details'] : null);
                }, 'moderation.notifications.reported');
            });
    }

    public function hideContentAction(): Action
    {
        return Action::make('hideContent')
            ->label(__('moderation.actions.hide.label'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->visible($this->moderationVisibility(fn (User $user, Post|Comment $target): bool => ! $target->isHidden() && $user->can('hide', $target)))
            ->requiresConfirmation()
            ->modalHeading(__('moderation.actions.hide.heading'))
            ->modalDescription(__('moderation.actions.hide.description'))
            ->modalSubmitActionLabel(__('moderation.actions.hide.submit'))
            ->action(function (array $arguments): void {
                $this->runModeration($arguments, function (User $user, Post|Comment $target): void {
                    app(ModerationService::class)->hide($user, $target);
                }, 'moderation.notifications.hidden');
            });
    }

    public function unhideContentAction(): Action
    {
        return Action::make('unhideContent')
            ->label(__('moderation.actions.unhide.label'))
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->size('sm')
            ->visible($this->moderationVisibility(fn (User $user, Post|Comment $target): bool => $target->isHidden() && $user->can('unhide', $target)))
            ->requiresConfirmation()
            ->modalHeading(__('moderation.actions.unhide.heading'))
            ->modalDescription(__('moderation.actions.unhide.description'))
            ->modalSubmitActionLabel(__('moderation.actions.unhide.submit'))
            ->action(function (array $arguments): void {
                $this->runModeration($arguments, function (User $user, Post|Comment $target): void {
                    app(ModerationService::class)->unhide($user, $target);
                }, 'moderation.notifications.unhidden');
            });
    }

    public function removeContentAction(): Action
    {
        return Action::make('removeContent')
            ->label(__('moderation.actions.remove.label'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible($this->moderationVisibility(fn (User $user, Post|Comment $target): bool => $user->can('hide', $target)))
            ->requiresConfirmation()
            ->modalHeading(__('moderation.actions.remove.heading'))
            ->modalDescription(__('moderation.actions.remove.description'))
            ->modalSubmitActionLabel(__('moderation.actions.remove.submit'))
            ->action(function (array $arguments): void {
                $this->runModeration($arguments, function (User $user, Post|Comment $target): void {
                    app(ModerationService::class)->remove($user, $target);

                    if ($target instanceof Post && $this instanceof PostPage) {
                        $space = $target->space;
                        $urls = app(CommunityUrls::class);

                        $this->redirect(($space !== null ? $urls->space($space, $user) : null) ?? $urls->feed($user) ?? '/');
                    }
                }, 'moderation.notifications.removed');
            });
    }

    /**
     * The target of the action arguments, if the member can see it (else null).
     *
     * @param  array<string, mixed>  $arguments
     */
    protected function resolveModerationTarget(array $arguments): Post|Comment|null
    {
        $type = $arguments['type'] ?? null;
        $uuid = $arguments['id'] ?? null;
        $user = $this->moderationActor();

        if (! in_array($type, ['post', 'comment'], true) || ! is_string($uuid) || $uuid === '' || $user === null) {
            return null;
        }

        $key = $this->moderationKey($arguments);

        if (isset($this->moderationTargets[$key])) {
            return $this->moderationTargets[$key];
        }

        $target = $type === 'post'
            ? Post::query()->where('uuid', $uuid)->first()
            : Comment::query()->where('uuid', $uuid)->first();

        if ($target === null || ! $user->can('view', $target)) {
            return null;
        }

        return $this->moderationTargets[$key] = $target;
    }

    /**
     * A visibility closure over the resolved target.
     *
     * @param  Closure(User, Post|Comment): bool  $rule
     * @return Closure(array<string, mixed>): bool
     */
    protected function moderationVisibility(Closure $rule): Closure
    {
        return function (array $arguments) use ($rule): bool {
            $user = $this->moderationActor();
            $target = $this->resolveModerationTarget($arguments);

            return $user !== null && $target !== null && $rule($user, $target);
        };
    }

    /**
     * Runs a moderation write on a freshly resolved target and reports the outcome in a notification.
     *
     * @param  array<string, mixed>  $arguments
     * @param  Closure(User, Post|Comment): void  $write
     */
    protected function runModeration(array $arguments, Closure $write, string $successKey): void
    {
        unset($this->moderationTargets[$this->moderationKey($arguments)]);

        $user = $this->moderationActor();
        $target = $this->resolveModerationTarget($arguments);

        abort_if($user === null || $target === null, 404);

        try {
            $write($user, $target);
        } catch (CommunityException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('community.errors.not_allowed'))->send();

            return;
        }

        unset($this->moderationTargets[$this->moderationKey($arguments)]);

        Notification::make()->success()->title(__($successKey))->send();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function moderationKey(array $arguments): string
    {
        $type = $arguments['type'] ?? null;
        $uuid = $arguments['id'] ?? null;

        return (is_string($type) ? $type : '').':'.(is_string($uuid) ? $uuid : '');
    }

    protected function moderationActor(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }
}
