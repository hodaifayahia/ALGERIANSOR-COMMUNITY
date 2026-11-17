<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\Actions;

use App\Enums\EventStatus;
use App\Filament\Shared\Pages\Events\EventCheckIn;
use App\Models\Event;
use App\Models\User;
use App\Support\Events\EventService;
use App\Support\Events\EventsException;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Record actions of EventResource (table and edit page): publish, cancel, open the check-in page, export attendance.
 * Writes go through EventService, which authorises again; refusals become danger notifications.
 */
final class EventActions
{
    public static function publish(): Action
    {
        return Action::make('publish')
            ->label(__('events.actions.publish'))
            ->icon(Heroicon::OutlinedMegaphone)
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(__('events.actions.publish_confirm'))
            ->visible(fn (Event $record): bool => $record->status === EventStatus::Draft && ! $record->trashed() && self::actor()->can('update', $record))
            ->action(fn (Event $record) => self::attempt(
                fn (EventService $service, User $actor) => $service->publish($actor, $record),
                'events.toasts.published',
            ));
    }

    public static function cancel(): Action
    {
        return Action::make('cancelEvent')
            ->label(__('events.actions.cancel_event'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('events.actions.cancel_event_confirm'))
            ->visible(fn (Event $record): bool => $record->status !== EventStatus::Cancelled && ! $record->hasEnded() && ! $record->trashed() && self::actor()->can('update', $record))
            ->action(fn (Event $record) => self::attempt(
                fn (EventService $service, User $actor) => $service->cancel($actor, $record),
                'events.toasts.cancelled',
            ));
    }

    public static function checkIn(): Action
    {
        return Action::make('checkIn')
            ->label(__('events.actions.check_in_page'))
            ->icon(Heroicon::OutlinedQrCode)
            ->color('gray')
            ->visible(fn (Event $record): bool => self::actor()->can('checkIn', $record))
            ->url(fn (Event $record): string => EventCheckIn::getUrl(['event' => $record->uuid]));
    }

    public static function export(): Action
    {
        return Action::make('exportAttendance')
            ->label(__('events.actions.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (Event $record): bool => ! $record->trashed() && self::actor()->can('exportAttendance', $record))
            ->url(fn (Event $record): string => route('events.attendance', $record->uuid));
    }

    /**
     * Filament's delete action (EventPolicy `delete`), writing through EventService.
     */
    public static function delete(DeleteAction $action): DeleteAction
    {
        return $action->using(function (Event $record): bool {
            app(EventService::class)->delete(self::actor(), $record);

            return true;
        });
    }

    private static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return $user;
    }

    private static function attempt(Closure $write, string $toast): void
    {
        try {
            $write(app(EventService::class), self::actor());
        } catch (EventsException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('events.errors.not_allowed'))->send();

            return;
        }

        Notification::make()->success()->title(__($toast))->send();
    }
}
