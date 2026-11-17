<?php

declare(strict_types=1);

namespace App\Filament\Shared\Pages\Events;

use App\Enums\RegistrationStatus;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use App\Support\Events\EventsException;
use App\Support\Events\EventTicketQr;
use App\Support\Events\RegistrationService;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

/**
 * One event (Phases 5-6 contract §8.1): details, seats, registration and ticket; organisers see attendance links. In
 * the student, teacher and admin panels. The event is bound by UUID through the scoped query and answers 404 unless the
 * member can view it; every request re-resolves it and every action authorises again (RegistrationService).
 */
class ViewEvent extends Page
{
    use CampusPage;

    protected static ?string $slug = 'events/{event}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.events.view-event';

    #[Locked]
    public string $eventUuid = '';

    private ?Event $resolvedEvent = null;

    private ?EventRegistration $resolvedRegistration = null;

    private bool $registrationResolved = false;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! CampusParticipation::featureOn('events')) {
            return false;
        }

        return static::inPanel('student', 'teacher')
            ? CampusParticipation::isParticipant($user, 'events')
            : static::isAdminPanelMember($user) && $user->can('viewAny', Event::class);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'events.view';
    }

    public function mount(Event $event): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $event), 404);

        $this->eventUuid = $event->uuid;
        $this->resolvedEvent = $event;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getEvent()->title;
    }

    public function getEvent(): Event
    {
        if ($this->resolvedEvent === null) {
            $event = Event::query()->where('uuid', $this->eventUuid)->first();

            abort_unless($event !== null && $this->getMember()->can('view', $event), 404);

            $this->resolvedEvent = $event;
        }

        return $this->resolvedEvent;
    }

    /**
     * The member's registration (any status), if any.
     */
    public function registration(): ?EventRegistration
    {
        if (! $this->registrationResolved) {
            $this->resolvedRegistration = EventRegistration::query()
                ->where('event_id', $this->getEvent()->getKey())
                ->where('user_id', $this->getMember()->getKey())
                ->first();
            $this->registrationResolved = true;
        }

        return $this->resolvedRegistration;
    }

    /**
     * The member's position on the waiting list (1 = next), or null.
     */
    public function waitlistPosition(): ?int
    {
        $registration = $this->registration();

        if ($registration?->status !== RegistrationStatus::Waitlisted) {
            return null;
        }

        return EventRegistration::query()
            ->where('event_id', $registration->event_id)
            ->waitlisted()
            ->where(fn ($query) => $query
                ->where('created_at', '<', $registration->created_at)
                ->orWhere(fn ($query) => $query->where('created_at', $registration->created_at)->where('id', '<=', $registration->id)))
            ->count();
    }

    public function ticketSvg(): ?string
    {
        $registration = $this->registration();

        return $registration?->status === RegistrationStatus::Registered ? app(EventTicketQr::class)->svg($registration) : null;
    }

    public function canManage(): bool
    {
        return $this->getMember()->can('update', $this->getEvent());
    }

    /**
     * Registered and waitlisted counts for the organiser panel.
     *
     * @return array{registered: int, waitlisted: int, checked_in: int}
     */
    public function attendance(): array
    {
        $counts = EventRegistration::query()
            ->where('event_id', $this->getEvent()->getKey())
            ->selectRaw('status, count(*) as total, sum(case when checked_in_at is null then 0 else 1 end) as checked')
            ->groupBy('status')
            ->get()
            ->keyBy(fn (EventRegistration $row): string => $row->status->value);

        return [
            'registered' => (int) ($counts->get(RegistrationStatus::Registered->value)?->getAttribute('total') ?? 0),
            'waitlisted' => (int) ($counts->get(RegistrationStatus::Waitlisted->value)?->getAttribute('total') ?? 0),
            'checked_in' => (int) ($counts->get(RegistrationStatus::Registered->value)?->getAttribute('checked') ?? 0),
        ];
    }

    public function manageUrl(): ?string
    {
        $panel = static::inPanel('teacher') ? 'teacher' : (static::inPanel('admin') ? 'admin' : null);

        return $panel === null ? null : EventResource::getUrl('edit', ['record' => $this->getEvent()], panel: $panel);
    }

    public function checkInUrl(): ?string
    {
        return static::inPanel('teacher', 'admin') && $this->getMember()->can('checkIn', $this->getEvent())
            ? EventCheckIn::getUrl(['event' => $this->getEvent()->uuid])
            : null;
    }

    public function registerAction(): Action
    {
        return Action::make('register')
            ->label(fn (): string => $this->getEvent()->isFull() ? __('events.actions.join_waitlist') : __('events.actions.register'))
            ->icon(Heroicon::OutlinedTicket)
            ->visible(fn (): bool => $this->registration()?->isActive() !== true
                && $this->getMember()->can('register', $this->getEvent())
                && (! $this->getEvent()->isFull() || $this->getEvent()->waitlist_enabled))
            ->action(fn () => $this->attempt(
                fn (RegistrationService $service, User $member, Event $event): string => $service->register($member, $event)->status === RegistrationStatus::Waitlisted ? 'waitlisted' : 'registered',
            ));
    }

    public function cancelRegistrationAction(): Action
    {
        return Action::make('cancelRegistration')
            ->label(__('events.actions.cancel_registration'))
            ->icon(Heroicon::OutlinedXMark)
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalDescription(__('events.actions.cancel_registration_confirm'))
            ->visible(fn (): bool => $this->getMember()->can('cancelRegistration', $this->getEvent()))
            ->action(fn () => $this->attempt(function (RegistrationService $service, User $member, Event $event): string {
                $service->cancel($member, $event);

                return 'registration_cancelled';
            }));
    }

    /**
     * Runs a registration write on fresh state; refusals become danger notifications.
     *
     * @param  Closure(RegistrationService, User, Event): string  $write
     */
    protected function attempt(Closure $write): void
    {
        $this->resolvedEvent = null;
        $event = $this->getEvent();

        try {
            $toast = $write(app(RegistrationService::class), $this->getMember(), $event);
        } catch (EventsException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title(__('events.errors.not_allowed'))->send();

            return;
        } finally {
            $this->resolvedEvent = null;
            $this->registrationResolved = false;
        }

        Notification::make()->success()->title(__('events.toasts.'.$toast))->send();
    }
}
