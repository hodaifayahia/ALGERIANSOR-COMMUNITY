<?php

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\Events\EventCancelled;
use App\Notifications\Events\WaitlistPromoted;
use App\Support\Events\EventService;
use App\Support\Events\EventsException;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;

/*
 * EventService (Phases 5-6 contract §6, ADR P56-J): creation, schedule and format rules, publication, cancellation
 * with notifications, deletion, and the institution isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
    $this->service = app(EventService::class);
});

/**
 * @return array<string, mixed>
 */
function eventsServiceData(array $overrides = []): array
{
    return [
        'title' => '  ورشة الإسعافات الأولية  ',
        'description' => '<p>تدريب عملي</p><script>alert(1)</script>',
        'type' => 'workshop',
        'format' => 'on_site',
        'location' => 'قاعة 12',
        'online_url' => 'https://ignored.example.org',
        'starts_at' => now()->addDays(5)->setTime(10, 0)->toDateTimeString(),
        'ends_at' => now()->addDays(5)->setTime(12, 0)->toDateTimeString(),
        'registration_deadline' => now()->addDays(4)->toDateTimeString(),
        'capacity' => 30,
        'waitlist_enabled' => true,
        'is_public' => true,
        ...$overrides,
    ];
}

function eventsWorldEvent(User $organiser, array $attributes = []): Event
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->organisedBy($organiser)->create($attributes));
}

it('creates a sanitised draft organised by the teacher in their institution', function (): void {
    $teacher = $this->world->openTeacher['a'];
    actingAs($teacher);

    $event = $this->service->create($teacher, eventsServiceData(['institution_id' => $this->world->b->id]));

    expect($event->status)->toBe(EventStatus::Draft)
        ->and($event->title)->toBe('ورشة الإسعافات الأولية')
        ->and($event->organizer_id)->toBe($teacher->id)
        ->and($event->institution_id)->toBe($this->world->a->id)
        ->and($event->description)->not->toContain('<script')
        ->and($event->online_url)->toBeNull()
        ->and($event->capacity)->toBe(30);
});

it('lets a national administrator choose the institution', function (): void {
    actingAs($this->world->national);

    $event = $this->service->create($this->world->national, eventsServiceData(['institution_id' => $this->world->b->id]));

    expect($event->institution_id)->toBe($this->world->b->id);
});

it('refuses students and invalid schedules', function (): void {
    $student = $this->world->alone['a'];
    actingAs($student);

    expect(fn () => $this->service->create($student, eventsServiceData()))->toThrow(AuthorizationException::class);

    $teacher = $this->world->openTeacher['a'];
    actingAs($teacher);

    $errors = fn (array $overrides): array => (function () use ($teacher, $overrides): array {
        try {
            $this->service->create($teacher, eventsServiceData($overrides));
        } catch (ValidationException $exception) {
            return array_keys($exception->errors());
        }

        return [];
    })();

    expect($errors(['ends_at' => now()->addDays(5)->setTime(9, 0)->toDateTimeString()]))->toBe(['ends_at'])
        ->and($errors(['registration_deadline' => now()->addDays(6)->toDateTimeString()]))->toBe(['registration_deadline'])
        ->and($errors(['location' => '']))->toBe(['location'])
        ->and($errors(['format' => EventFormat::Online->value, 'online_url' => 'javascript:alert(1)']))->toBe(['online_url'])
        ->and($errors(['title' => '']))->toBe(['title']);
});

it('publishes a draft once and refuses started events', function (): void {
    $teacher = $this->world->teacher['a'];
    actingAs($teacher);
    $draft = eventsWorldEvent($teacher);

    $this->service->publish($teacher, $draft);

    expect($draft->fresh()->status)->toBe(EventStatus::Published)
        ->and(fn () => $this->service->publish($teacher, $draft->fresh()))->toThrow(EventsException::class);

    $past = eventsWorldEvent($teacher, ['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);

    expect(fn () => $this->service->publish($teacher, $past))->toThrow(EventsException::class, __('events.errors.already_started'));
});

it('only lets the organiser or an administrator of the institution write', function (): void {
    $event = $this->world->event['a'];

    actingAs($this->world->openTeacher['a']);
    expect(fn () => $this->service->update($this->world->openTeacher['a'], $event, ['title' => 'x']))->toThrow(AuthorizationException::class);

    actingAs($this->world->admin['b']);
    expect(fn () => $this->service->cancel($this->world->admin['b'], $event))->toThrow(AuthorizationException::class);

    actingAs($this->world->admin['a']);
    $this->service->update($this->world->admin['a'], $event, ['title' => 'عنوان جديد']);

    expect($event->fresh()->title)->toBe('عنوان جديد')
        ->and($event->fresh()->organizer_id)->toBe($this->world->teacher['a']->id);
});

it('promotes the waiting list when the capacity grows', function (): void {
    $teacher = $this->world->teacher['a'];
    actingAs($teacher);
    $event = $this->world->event['a'];
    $event->update(['capacity' => 1]);
    $waiting = EventRegistration::factory()->waitlisted()->create(['event_id' => $event->id, 'user_id' => $this->world->alone['a']->id]);

    $this->service->update($teacher, $event, ['capacity' => 5]);

    expect($waiting->fresh()->status)->toBe(RegistrationStatus::Registered);
    Notification::assertSentTo($this->world->alone['a'], WaitlistPromoted::class);
});

it('cancels a published event and notifies its active registrants only', function (): void {
    $teacher = $this->world->teacher['a'];
    actingAs($teacher);
    $event = $this->world->event['a'];
    EventRegistration::factory()->cancelled()->create(['event_id' => $event->id, 'user_id' => $this->world->alone['a']->id]);

    $this->service->cancel($teacher, $event);

    expect($event->fresh()->status)->toBe(EventStatus::Cancelled)
        ->and(fn () => $this->service->update($teacher, $event->fresh(), ['title' => 'x']))->toThrow(EventsException::class);

    Notification::assertSentTo($this->world->shared['a'], EventCancelled::class, function (EventCancelled $notification, array $channels, User $notifiable): bool {
        $payload = $notification->toDatabase($notifiable);

        return $payload['viewData']['category'] === 'events'
            && $payload['viewData']['actor_uuid'] === $this->world->teacher['a']->uuid
            && $payload['viewData']['target_uuid'] === $this->world->event['a']->uuid;
    });
    Notification::assertNotSentTo($this->world->alone['a'], EventCancelled::class);
});

it('soft deletes through the policy', function (): void {
    $teacher = $this->world->teacher['a'];
    actingAs($teacher);

    $this->service->delete($teacher, $this->world->event['a']);

    expect(Event::withTrashed()->find($this->world->event['a']->id)?->trashed())->toBeTrue();
});
