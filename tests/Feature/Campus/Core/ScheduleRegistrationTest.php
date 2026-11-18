<?php

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\Events\EventReminder;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\artisan;

/*
 * Campus scheduled tasks (ADR P56-I/J, routes/console.php): announcements every five minutes and event reminders
 * hourly, both on one server without overlapping; reminders only for events starting within
 * asr.events.reminder_hours, never for events already started.
 */

function campusScheduledCommand(string $signature): ?ScheduledEvent
{
    return collect(app(Schedule::class)->events())
        ->first(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, $signature));
}

/**
 * A published event of institution A starting at the given time, with one registered member.
 */
function campusReminderEvent(CampusWorld $world, User $member, Carbon $startsAt): Event
{
    $event = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()
        ->organisedBy($world->teacher['a'])
        ->published()
        ->withCapacity(5)
        ->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(2)]));

    EventRegistration::factory()->create(['event_id' => $event->id, 'user_id' => $member->id]);

    return $event;
}

it('dispatches the announcements every five minutes on one server without overlapping', function (): void {
    $event = campusScheduledCommand('announcements:dispatch');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *')
        ->and($event->onOneServer)->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('sends the event reminders hourly on one server without overlapping', function (): void {
    $event = campusScheduledCommand('events:send-reminders');

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->onOneServer)->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('reminds an event at the edge of the window once, never one just outside or already started', function (): void {
    Notification::fake();
    $world = CampusWorld::create();
    config(['asr.events.reminder_hours' => 24]);
    $this->travelTo(Carbon::parse('2026-11-18 10:00:00'));

    $edge = campusReminderEvent($world, $world->alone['a'], now()->addHours(24));
    $outside = campusReminderEvent($world, $world->blocked['a'], now()->addHours(24)->addSecond());
    $started = campusReminderEvent($world, $world->openTeacher['a'], now()->subMinute());

    artisan('events:send-reminders')->assertSuccessful();
    artisan('events:send-reminders')->assertSuccessful();

    expect($edge->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($outside->fresh()->reminder_sent_at)->toBeNull()
        ->and($started->fresh()->reminder_sent_at)->toBeNull();

    Notification::assertSentToTimes($world->alone['a'], EventReminder::class, 1);
    Notification::assertNotSentTo($world->blocked['a'], EventReminder::class);
    Notification::assertNotSentTo($world->openTeacher['a'], EventReminder::class);
});

it('reminds an event starting one second from now and follows the configured window', function (): void {
    Notification::fake();
    $world = CampusWorld::create();
    config(['asr.events.reminder_hours' => 2]);
    $this->travelTo(Carbon::parse('2026-11-18 10:00:00'));

    $imminent = campusReminderEvent($world, $world->alone['a'], now()->addSecond());
    $beyondShorterWindow = campusReminderEvent($world, $world->blocked['a'], now()->addHours(3));

    artisan('events:send-reminders')->assertSuccessful();

    expect($imminent->fresh()->reminder_sent_at)->not->toBeNull()
        ->and($beyondShorterWindow->fresh()->reminder_sent_at)->toBeNull();

    Notification::assertSentToTimes($world->alone['a'], EventReminder::class, 1);
    Notification::assertNotSentTo($world->blocked['a'], EventReminder::class);

    $this->travel(1)->hours();
    artisan('events:send-reminders')->assertSuccessful();

    expect($beyondShorterWindow->fresh()->reminder_sent_at)->not->toBeNull();
    Notification::assertSentToTimes($world->blocked['a'], EventReminder::class, 1);
    Notification::assertSentToTimes($world->alone['a'], EventReminder::class, 1);
});
