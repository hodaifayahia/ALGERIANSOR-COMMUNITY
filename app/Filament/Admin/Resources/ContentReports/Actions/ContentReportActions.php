<?php

namespace App\Filament\Admin\Resources\ContentReports\Actions;

use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Message;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\ModerationService;
use App\Support\Community\ReportService;
use App\Support\Community\SpaceMembership;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingException;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Resolution actions of the reports queue (Phase 4 contract §8.3, §10), shared by the table and the view page. Each
 * acts on every open report of the reported item at once, with an optional note, and needs `resolve` on the report
 * (ContentReportPolicy); the services authorise the moderation itself (`hide`, `Moderate:Post`) and audit it.
 *
 * - Dismiss: the item is acceptable. An item hidden automatically becomes visible again (unhide dismisses its reports).
 * - Hide: the item stays hidden by the administrator; reports actioned.
 * - Remove: the item is deleted (soft); reports actioned.
 * - Ban the author from the space, then hide the item; reports actioned.
 */
final class ContentReportActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::dismiss(), self::hide(), self::remove(), self::banAuthor(), self::dismissMessage(), self::removeMessage()];
    }

    /**
     * Message reports (Phases 5-6, ADR P56-E): the message is acceptable; its open reports are dismissed.
     */
    public static function dismissMessage(): Action
    {
        return self::make('dismiss_message', Heroicon::OutlinedCheckCircle, 'success')
            ->visible(fn (ContentReport $record): bool => $record->status === ReportStatus::Open && self::message($record) !== null)
            ->action(function (ContentReport $record, array $data): void {
                self::runOnMessage($record, function (User $actor, Message $message, ?string $note): void {
                    app(MessageService::class)->dismissReports($actor, $message, $note);
                }, $data, 'dismissed');
            });
    }

    /**
     * Message reports (Phases 5-6, ADR P56-E): the message is deleted for everyone; its open reports are actioned.
     */
    public static function removeMessage(): Action
    {
        return self::make('remove_message', Heroicon::OutlinedTrash, 'danger')
            ->visible(fn (ContentReport $record): bool => $record->status === ReportStatus::Open && ! (self::message($record)?->trashed() ?? true))
            ->action(function (ContentReport $record, array $data): void {
                self::runOnMessage($record, function (User $actor, Message $message, ?string $note): void {
                    app(MessageService::class)->adminRemove($actor, $message, $note);
                }, $data, 'removed');
            });
    }

    /**
     * The reported message (Phases 5-6), soft-deleted ones included; null for posts and comments.
     */
    public static function message(ContentReport $record): ?Message
    {
        if ($record->reportable_type !== (new Message)->getMorphClass()) {
            return null;
        }

        $target = $record->getRelationValue('reportable');

        return $target instanceof Message ? $target : null;
    }

    public static function dismiss(): Action
    {
        return self::make('dismiss', Heroicon::OutlinedCheckCircle, 'success')
            ->visible(fn (ContentReport $record): bool => self::isActionable($record))
            ->action(function (ContentReport $record, array $data): void {
                self::run($record, function (User $actor, Post|Comment $target, ?string $note): void {
                    app(ReportService::class)->dismiss($actor, $target, $note);

                    if ($target->hidden_at !== null && $target->hidden_by === null && ! $target->trashed()) {
                        app(ModerationService::class)->unhide($actor, $target);
                    }
                }, $data, 'dismissed');
            });
    }

    public static function hide(): Action
    {
        return self::make('hide', Heroicon::OutlinedEyeSlash, 'warning')
            ->visible(fn (ContentReport $record): bool => self::isActionable($record, function (Post|Comment $target): bool {
                return ! $target->trashed() && ($target->hidden_at === null || $target->hidden_by === null);
            }))
            ->action(function (ContentReport $record, array $data): void {
                self::run($record, function (User $actor, Post|Comment $target, ?string $note): void {
                    app(ModerationService::class)->hide($actor, $target, $note);
                }, $data, 'hidden');
            });
    }

    public static function remove(): Action
    {
        return self::make('remove', Heroicon::OutlinedTrash, 'danger')
            ->visible(fn (ContentReport $record): bool => self::isActionable($record, fn (Post|Comment $target): bool => ! $target->trashed()))
            ->action(function (ContentReport $record, array $data): void {
                self::run($record, function (User $actor, Post|Comment $target, ?string $note): void {
                    app(ModerationService::class)->remove($actor, $target, $note);
                }, $data, 'removed');
            });
    }

    public static function banAuthor(): Action
    {
        return self::make('ban_author', Heroicon::OutlinedNoSymbol, 'danger')
            ->visible(fn (ContentReport $record): bool => self::isActionable($record, function (Post|Comment $target): bool {
                return ! $target->trashed() && $target->author !== null && self::spaceOf($target) !== null;
            }))
            ->action(function (ContentReport $record, array $data): void {
                self::run($record, function (User $actor, Post|Comment $target, ?string $note): void {
                    $space = self::spaceOf($target);
                    $author = $target->author;

                    if ($space === null || $author === null) {
                        throw CommunityException::because('not_allowed');
                    }

                    app(SpaceMembership::class)->ban($actor, $space, $author);
                    app(ModerationService::class)->hide($actor, $target, $note);
                }, $data, 'banned');
            });
    }

    /**
     * The reported post or comment, soft-deleted ones included.
     */
    public static function target(ContentReport $record): Post|Comment|null
    {
        $target = $record->reportable;

        return $target instanceof Post || $target instanceof Comment ? $target : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Closure(User, Message, ?string): void  $write
     */
    private static function runOnMessage(ContentReport $record, Closure $write, array $data, string $successKey): void
    {
        $actor = Filament::auth()->user();
        $message = self::message($record);

        if (! $actor instanceof User || $message === null) {
            return;
        }

        $note = is_string($data['note'] ?? null) && trim($data['note']) !== '' ? trim($data['note']) : null;

        try {
            $write($actor, $message, $note);
        } catch (MessagingException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('community.errors.not_allowed'))->send();

            return;
        }

        $record->refresh();

        Notification::make()->success()->title(__("moderation.admin.notifications.{$successKey}"))->send();
    }

    private static function make(string $key, Heroicon $icon, string $color): Action
    {
        return Action::make(str($key)->camel()->toString())
            ->label(__("moderation.admin.actions.{$key}.label"))
            ->icon($icon)
            ->color($color)
            ->authorize('resolve')
            ->requiresConfirmation()
            ->modalHeading(__("moderation.admin.actions.{$key}.heading"))
            ->modalDescription(__("moderation.admin.actions.{$key}.description"))
            ->modalSubmitActionLabel(__("moderation.admin.actions.{$key}.submit"))
            ->schema([
                Textarea::make('note')
                    ->label(__('models.attributes.resolution_note'))
                    ->helperText(__('moderation.admin.actions.note_help'))
                    ->maxLength(500)
                    ->rows(3),
            ]);
    }

    /**
     * An open report whose item still exists (and passes the extra rule).
     *
     * @param  (Closure(Post|Comment): bool)|null  $rule
     */
    private static function isActionable(ContentReport $record, ?Closure $rule = null): bool
    {
        $target = self::target($record);

        return $record->status === ReportStatus::Open
            && $target !== null
            && ($rule === null || $rule($target));
    }

    /**
     * @param  Closure(User, Post|Comment, ?string): void  $write
     * @param  array<string, mixed>  $data
     */
    private static function run(ContentReport $record, Closure $write, array $data, string $successKey): void
    {
        $actor = Filament::auth()->user();
        $target = self::target($record);

        if (! $actor instanceof User || $target === null) {
            return;
        }

        $note = is_string($data['note'] ?? null) && trim($data['note']) !== '' ? trim($data['note']) : null;

        try {
            DB::transaction(fn () => $write($actor, $target, $note));
        } catch (CommunityException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('community.errors.not_allowed'))->send();

            return;
        }

        $record->refresh();

        Notification::make()->success()->title(__("moderation.admin.notifications.{$successKey}"))->send();
    }

    private static function spaceOf(Post|Comment $target): ?Space
    {
        $post = $target instanceof Comment ? $target->post : $target;

        return $post?->space;
    }
}
