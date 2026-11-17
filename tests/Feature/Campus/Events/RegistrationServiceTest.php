<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\Events\EventRegistrationConfirmed;
use App\Notifications\Events\EventReminder;
use App\Notifications\Events\WaitlistPromoted;
use App\Support\Events\EventsException;
use App\Support\Events\RegistrationService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;

/*
 * RegistrationService (Phases 5-6 contract §6, ADR P56-J): registration, waiting list, refusals, cancellation with
 * promotion, check-in and its undo, and the reminders.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
    $this->service = app(RegistrationService::class);
});

function eventsRegistrationOf(Event $event, User $user): ?EventRegistration
{
    return EventRegistration::query()->where('event_id', $event->id)->where('user_id', $user->id)->first();
}

function eventsSmallEvent(CampusWorld $world, int $capacity, bool $waitlist = true, array $attributes = []): Event
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()
        ->organisedBy($world->teacher['a'])
        ->published()
        ->withCapacity($capacity)
        ->create(['waitlist_enabled' => $waitlist, ...$attributes]));
}

it('registers while seats remain, then waitlists, then refuses without a waiting list', function (): void {
    $world = $this->world;
    $event = eventsSmallEvent($world, 1);
    actingAs($world->alone['a']);

    $first = $this->service->register($world->alone['a'], $event);
    $second = $this->service->register($world->blocked['a'], $event);

    expect($first->status)->toBe(RegistrationStatus::Registered)
        ->and($first->ticket_code)->toHaveLength(32)
        ->and($second->status)->toBe(RegistrationStatus::Waitlisted)
        ->and(fn () => $this->service->register($world->alone['a'], $event))->toThrow(EventsException::class, __('events.errors.already_registered'));

    Notification::assertSentTo($world->alone['a'], EventRegistrationConfirmed::class);
    Notification::assertSentTo($world->blocked['a'], EventRegistrationConfirmed::class, fn (EventRegistrationConfirmed $notification, array $channels, User $notifiable): bool => $notification->toDatabase($notifiable)['title'] === __('events.notifications.waitlisted.title', ['event' => e($event->title)]));

    $closed = eventsSmallEvent($world, 1, waitlist: false);
    $this->service->register($world->alone['a'], $closed);

    expect(fn () => $this->service->register($world->blocked['a'], $closed))->toThrow(EventsException::class, __('events.errors.full'));
});

it('refuses the organiser, other institutions, drafts and closed registrations', function (): void {
    $world = $this->world;

    expect(fn () => $this->service->register($world->teacher['a'], $world->event['a']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->register($world->alone['b'], $world->event['a']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->register($world->national, $world->event['a']))->toThrow(AuthorizationException::class);

    $draft = eventsSmallEvent($world, 5, attributes: ['status' => EventStatus::Draft]);
    $deadlinePassed = eventsSmallEvent($world, 5, attributes: ['registration_deadline' => now()->subMinute()]);

    expect(fn () => $this->service->register($world->alone['a'], $draft))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->register($world->alone['a'], $deadlinePassed))->toThrow(AuthorizationException::class);
});

it('frees the seat on cancellation and promotes the oldest waitlisted member', function (): void {
    $world = $this->world;
    $event = eventsSmallEvent($world, 1);
    $this->service->register($world->alone['a'], $event);
    $this->travel(1)->minutes();
    $this->service->register($world->blocked['a'], $event);
    $this->travel(1)->minutes();
    $this->service->register($world->shared['a'], $event);

    $this->service->cancel($world->alone['a'], $event);

    expect(eventsRegistrationOf($event, $world->alone['a']))->status->toBe(RegistrationStatus::Cancelled)
        ->and(eventsRegistrationOf($event, $world->blocked['a']))->status->toBe(RegistrationStatus::Registered)
        ->and(eventsRegistrationOf($event, $world->shared['a']))->status->toBe(RegistrationStatus::Waitlisted);

    Notification::assertSentTo($world->blocked['a'], WaitlistPromoted::class);
    Notification::assertNotSentTo($world->shared['a'], WaitlistPromoted::class);

    $this->service->cancel($world->shared['a'], $event);
    $again = $this->service->register($world->alone['a'], $event);

    expect($again->status)->toBe(RegistrationStatus::Waitlisted)
        ->and(fn () => $this->service->cancel($world->shared['a'], $event))->toThrow(AuthorizationException::class);
});

it('lets the organiser remove a registration, which promotes the waiting list', function (): void {
    $world = $this->world;
    $event = eventsSmallEvent($world, 1);
    $held = $this->service->register($world->alone['a'], $event);
    $this->service->register($world->blocked['a'], $event);

    expect(fn () => $this->service->remove($world->openTeacher['a'], $held))->toThrow(AuthorizationException::class);

    $this->service->remove($world->teacher['a'], $held);

    expect($held->fresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and(eventsRegistrationOf($event, $world->blocked['a']))->status->toBe(RegistrationStatus::Registered);
});

it('checks in a ticket once, refuses wrong tickets and undoes', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $ticket = $world->registration['a'];
    $other = eventsSmallEvent($world, 5);
    $otherTicket = EventRegistration::factory()->create(['event_id' => $other->id, 'user_id' => $world->alone['a']->id]);
    $waitlisted = EventRegistration::factory()->waitlisted()->create(['event_id' => $event->id, 'user_id' => $world->alone['a']->id]);
    $cancelled = EventRegistration::factory()->cancelled()->create(['event_id' => $event->id, 'user_id' => $world->blocked['a']->id]);
    $organiser = $world->teacher['a'];

    $checked = $this->service->checkIn($organiser, $event, ' '.$ticket->ticket_code.' ');

    expect($checked->checked_in_at)->not->toBeNull()
        ->and($checked->checked_in_by)->toBe($organiser->id)
        ->and(fn () => $this->service->checkIn($organiser, $event, $ticket->ticket_code))->toThrow(EventsException::class)
        ->and(fn () => $this->service->checkIn($organiser, $event, $otherTicket->ticket_code))->toThrow(EventsException::class, __('events.errors.unknown_ticket'))
        ->and(fn () => $this->service->checkIn($organiser, $event, 'nope'))->toThrow(EventsException::class, __('events.errors.unknown_ticket'))
        ->and(fn () => $this->service->checkIn($organiser, $event, $waitlisted->ticket_code))->toThrow(EventsException::class, __('events.errors.ticket_waitlisted'))
        ->and(fn () => $this->service->checkIn($organiser, $event, $cancelled->ticket_code))->toThrow(EventsException::class, __('events.errors.ticket_cancelled'))
        ->and(fn () => $this->service->checkIn($world->openTeacher['a'], $event, $ticket->ticket_code))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->checkIn($world->admin['b'], $event, $ticket->ticket_code))->toThrow(AuthorizationException::class);

    $this->service->undoCheckIn($world->admin['a'], $checked);

    expect($checked->fresh()->checked_in_at)->toBeNull()
        ->and(fn () => $this->service->undoCheckIn($organiser, $checked->fresh()))->toThrow(EventsException::class, __('events.errors.not_checked_in'));
});

it('sends the reminders once, to registered members only', function (): void {
    $world = $this->world;
    $soon = eventsSmallEvent($world, 5, attributes: ['starts_at' => now()->addHours(5), 'ends_at' => now()->addHours(7)]);
    EventRegistration::factory()->create(['event_id' => $soon->id, 'user_id' => $world->alone['a']->id]);
    EventRegistration::factory()->waitlisted()->create(['event_id' => $soon->id, 'user_id' => $world->blocked['a']->id]);
    $later = eventsSmallEvent($world, 5, attributes: ['starts_at' => now()->addHours(30), 'ends_at' => now()->addHours(32)]);
    EventRegistration::factory()->create(['event_id' => $later->id, 'user_id' => $world->shared['a']->id]);

    artisan('events:send-reminders')->assertSuccessful();
    artisan('events:send-reminders')->assertSuccessful();

    expect($soon->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($later->fresh()->reminder_sent_at)->toBeNull();

    Notification::assertSentToTimes($world->alone['a'], EventReminder::class, 1);
    Notification::assertNotSentTo($world->blocked['a'], EventReminder::class);
    Notification::assertNotSentTo($world->shared['a'], EventReminder::class);
});

it('mails the events category by preference and stays in the database channel', function (): void {
    $world = $this->world;
    $registration = $world->registration['a'];
    $notification = new EventReminder($world->event['a']);

    expect($notification->via($world->shared['a']))->toContain('database')
        ->and($notification->shouldSend($world->shared['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->alone['b'], 'database'))->toBeFalse()
        ->and($notification->toDatabase($world->shared['a'])['viewData'])->toMatchArray([
            'category' => 'events',
            'target_uuid' => $world->event['a']->uuid,
        ])
        ->and($registration->event_id)->toBe($world->event['a']->id);
});
