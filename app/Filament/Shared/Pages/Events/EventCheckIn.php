<?php

declare(strict_types=1);

namespace App\Filament\Shared\Pages\Events;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Support\Campus\CampusParticipation;
use App\Support\Events\EventsException;
use App\Support\Events\RegistrationService;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

/**
 * Check-in of an event (Phases 5-6 contract §8.1, ADR P56-J): typed or scanned ticket code (`?code=`, prefilled by the
 * QR redirect), confirmation, a result banner, then the registered members checked in or still expected, with undo.
 * Teacher and admin panels; 404 unless the member may check in this event. Mobile-first: one column on phones.
 */
class EventCheckIn extends Page
{
    use CampusPage;

    protected static ?string $slug = 'events/{event}/check-in';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.events.event-check-in';

    #[Locked]
    public string $eventUuid = '';

    #[Url]
    public string $code = '';

    /** Result banner: success or danger. */
    public ?string $resultTone = null;

    public ?string $resultMessage = null;

    private ?Event $resolvedEvent = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! CampusParticipation::featureOn('events')) {
            return false;
        }

        if (static::inPanel('teacher')) {
            return $user->primaryRole() === Role::Teacher && CampusParticipation::isParticipant($user, 'events');
        }

        return static::isAdminPanelMember($user) && $user->can('viewAny', Event::class);
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'events.check-in';
    }

    public function mount(Event $event): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('checkIn', $event), 404);

        $this->eventUuid = $event->uuid;
        $this->resolvedEvent = $event;
        $this->code = mb_substr(trim($this->code), 0, 64);
    }

    public function getTitle(): string
    {
        return __('navigation.pages.event_check_in');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->getEvent()->title;
    }

    public function getEvent(): Event
    {
        if ($this->resolvedEvent === null) {
            $event = Event::query()->where('uuid', $this->eventUuid)->first();

            abort_unless($event !== null && $this->getMember()->can('checkIn', $event), 404);

            $this->resolvedEvent = $event;
        }

        return $this->resolvedEvent;
    }

    public function checkIn(): void
    {
        $this->resolvedEvent = null;

        try {
            $registration = app(RegistrationService::class)->checkIn($this->getMember(), $this->getEvent(), $this->code);
            $this->resultTone = 'success';
            $this->resultMessage = __('events.check_in.success', [
                'name' => $registration->user->display_name ?? __('events.common.deleted_member'),
            ]);
            $this->code = '';
        } catch (EventsException $exception) {
            $this->resultTone = 'danger';
            $this->resultMessage = $exception->getMessage();
        } catch (AuthorizationException) {
            $this->resultTone = 'danger';
            $this->resultMessage = __('events.errors.not_allowed');
        }
    }

    public function undoCheckIn(string $registrationUuid): void
    {
        $this->resolvedEvent = null;
        $registration = EventRegistration::query()
            ->where('uuid', $registrationUuid)
            ->where('event_id', $this->getEvent()->getKey())
            ->first();

        if ($registration === null) {
            return;
        }

        try {
            app(RegistrationService::class)->undoCheckIn($this->getMember(), $registration);
            $this->resultTone = 'success';
            $this->resultMessage = __('events.toasts.check_in_undone');
        } catch (EventsException $exception) {
            $this->resultTone = 'danger';
            $this->resultMessage = $exception->getMessage();
        } catch (AuthorizationException) {
            $this->resultTone = 'danger';
            $this->resultMessage = __('events.errors.not_allowed');
        }
    }

    /**
     * The registered members (seat holders), checked-in ones last checked in first, then the expected ones by name.
     *
     * @return array{checked: Collection<int, EventRegistration>, expected: Collection<int, EventRegistration>}
     */
    public function lists(): array
    {
        $registrations = EventRegistration::query()
            ->where('event_id', $this->getEvent()->getKey())
            ->where('status', RegistrationStatus::Registered->value)
            ->with('user')
            ->orderByDesc('checked_in_at')
            ->orderBy('id')
            ->get();

        return [
            'checked' => $registrations->filter(fn (EventRegistration $registration): bool => $registration->isCheckedIn())->values(),
            'expected' => $registrations->reject(fn (EventRegistration $registration): bool => $registration->isCheckedIn())
                ->sortBy(fn (EventRegistration $registration): string => (string) $registration->user?->display_name)
                ->values(),
        ];
    }
}
