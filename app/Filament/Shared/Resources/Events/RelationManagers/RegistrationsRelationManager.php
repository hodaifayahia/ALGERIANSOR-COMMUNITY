<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\RelationManagers;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Events\EventsException;
use App\Support\Events\RegistrationService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Registrations of an event (Phases 5-6 contract §8.2): registered first, then the waiting list (oldest first), then
 * cancellations; status filter; check in / undo and remove (= cancel the registration, which promotes the waiting
 * list). Writes go through RegistrationService, which authorises again (`checkIn` / `update` on the event).
 */
class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedTicket;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('events.registrations.title');
    }

    protected static function getModelLabel(): ?string
    {
        return __('models.event_registration.singular');
    }

    protected static function getPluralModelLabel(): ?string
    {
        return __('models.event_registration.plural');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [
                    RegistrationStatus::Registered->value,
                    RegistrationStatus::Waitlisted->value,
                ])
                ->orderBy('created_at')
                ->orderBy('id'))
            ->recordTitle(fn (EventRegistration $record): string => self::memberName($record))
            ->columns([
                TextColumn::make('member')
                    ->label(__('models.attributes.display_name'))
                    ->state(fn (EventRegistration $record): string => self::memberName($record))
                    ->description(fn (EventRegistration $record): ?string => $record->user?->email)
                    ->weight(FontWeight::Medium),
                TextColumn::make('status')
                    ->label(__('models.attributes.registration_status'))
                    ->badge(),
                TextColumn::make('created_at')->visibleFrom('md')
                    ->label(__('events.registrations.registered_at'))
                    ->dateTime('Y-m-d H:i'),
                TextColumn::make('checked_in_at')
                    ->label(__('models.attributes.checked_in_at'))
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.registration_status'))
                    ->options(RegistrationStatus::class),
            ])
            ->recordActions([
                Action::make('checkIn')
                    ->label(__('events.actions.check_in'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (EventRegistration $record): bool => $record->status === RegistrationStatus::Registered && ! $record->isCheckedIn() && $this->actor()->can('checkIn', $this->event()))
                    ->action(fn (EventRegistration $record) => $this->attempt(
                        fn (RegistrationService $service, User $actor): mixed => $service->checkIn($actor, $this->event(), $record->ticket_code),
                        'events.toasts.checked_in',
                    )),
                Action::make('undoCheckIn')
                    ->label(__('events.actions.undo_check_in'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('gray')
                    ->visible(fn (EventRegistration $record): bool => $record->isCheckedIn() && $this->actor()->can('checkIn', $this->event()))
                    ->action(fn (EventRegistration $record) => $this->attempt(
                        function (RegistrationService $service, User $actor) use ($record): void {
                            $service->undoCheckIn($actor, $record);
                        },
                        'events.toasts.check_in_undone',
                    )),
                Action::make('remove')
                    ->label(__('events.actions.remove_registration'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('events.actions.remove_registration_confirm'))
                    ->visible(fn (EventRegistration $record): bool => $record->isActive() && ! $this->event()->hasStarted() && $this->actor()->can('update', $this->event()))
                    ->action(fn (EventRegistration $record) => $this->attempt(
                        function (RegistrationService $service, User $actor) use ($record): void {
                            $service->remove($actor, $record);
                        },
                        'events.toasts.registration_removed',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTicket)
            ->emptyStateHeading(__('events.registrations.empty_heading'))
            ->emptyStateDescription(__('events.registrations.empty_description'));
    }

    protected static function memberName(EventRegistration $record): string
    {
        return $record->user->display_name ?? __('events.common.deleted_member');
    }

    protected function event(): Event
    {
        $event = $this->getOwnerRecord();

        if (! $event instanceof Event) {
            throw new LogicException('Registrations belong to an event.');
        }

        return $event;
    }

    protected function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return $user;
    }

    protected function attempt(Closure $write, string $toast): void
    {
        try {
            $write(app(RegistrationService::class), $this->actor());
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
