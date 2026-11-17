<?php

namespace App\Filament\Admin\Resources\News\Actions;

use App\Models\NewsPost;
use App\Models\User;
use App\Support\News\NewsException;
use App\Support\News\NewsService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use LogicException;

/**
 * Row and header actions of news articles (Phase 8 contract §8.2): publish now (a draft or scheduled article),
 * unpublish (back to draft) through NewsService, and "view on site" for a published article.
 */
final class NewsPostActions
{
    public static function publish(): Action
    {
        return Action::make('publish')
            ->label(__('news.actions.publish'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->color('success')
            ->requiresConfirmation()
            ->authorize('publish')
            ->visible(fn (NewsPost $record): bool => ! $record->trashed() && ! $record->isPublished())
            ->action(function (NewsPost $record, Action $action): void {
                self::run(fn (User $actor): NewsPost => app(NewsService::class)->publish($actor, $record), $action, 'news.actions.published');
            });
    }

    public static function unpublish(): Action
    {
        return Action::make('unpublish')
            ->label(__('news.actions.unpublish'))
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('warning')
            ->requiresConfirmation()
            ->authorize('publish')
            ->visible(fn (NewsPost $record): bool => ! $record->trashed() && $record->published_at !== null)
            ->action(function (NewsPost $record, Action $action): void {
                self::run(fn (User $actor): NewsPost => app(NewsService::class)->unpublish($actor, $record), $action, 'news.actions.unpublished');
            });
    }

    public static function viewOnSite(): Action
    {
        return Action::make('viewOnSite')
            ->label(__('news.actions.view_on_site'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (NewsPost $record): bool => $record->isPublished())
            ->url(fn (NewsPost $record): string => $record->url())
            ->openUrlInNewTab();
    }

    /**
     * @param  callable(User): NewsPost  $write
     */
    private static function run(callable $write, Action $action, string $successKey): void
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User) {
            throw new LogicException('A news action needs a signed-in member.');
        }

        try {
            $write($actor);
        } catch (NewsException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $action->halt();
        }

        Notification::make()->success()->title(__($successKey))->send();
    }
}
