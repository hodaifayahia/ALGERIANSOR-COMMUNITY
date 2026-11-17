<?php

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Events\EventEraser;
use App\Support\Events\PublicEventsProvider;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Modules;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The public events page (ADR P56-K) in the three locales, the module navigation, the featured `events` slot, and the
 * Law 18-07 eraser of the events track (ADR P56-M).
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

/**
 * @return array<string, Event>
 */
function eventsPublicFixture(CampusWorld $world): array
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        'listed' => Event::factory()->organisedBy($world->teacher['a'])->published()->public()->withCapacity(3)->create(['title' => 'فعالية عامة قادمة']),
        'private' => Event::factory()->organisedBy($world->teacher['a'])->published()->create(['title' => 'فعالية داخلية']),
        'draft' => Event::factory()->organisedBy($world->teacher['a'])->public()->create(['title' => 'مسودة عامة']),
        'past' => Event::factory()->organisedBy($world->teacher['a'])->published()->public()->past()->create(['title' => 'فعالية عامة منتهية']),
        'other' => Event::factory()->organisedBy($world->teacher['b'])->published()->public()->create(['title' => 'فعالية مؤسسة أخرى']),
    ]);
}

it('lists only the public published upcoming events of the public institution, in every locale', function (string $path): void {
    $events = eventsPublicFixture($this->world);

    get($path)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('events/Index')
            ->has('events', 1)
            ->where('events.0.uuid', $events['listed']->uuid)
            ->where('events.0.seats_left', 3)
            ->where('events.0.registration_open', true));
})->with(['/events', '/fr/events', '/en/events']);

it('serves the page to signed-in members too, without per-viewer data', function (): void {
    eventsPublicFixture($this->world);
    actingAs($this->world->shared['b']);

    get('/events')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('events', 1));
});

it('makes the events module available in the public navigation', function (): void {
    expect(Modules::available('events'))->toBeTrue()
        ->and(Modules::routeName('events'))->toBe('events.index');
});

it('feeds the featured events slot in the presenter shape', function (): void {
    $events = eventsPublicFixture($this->world);

    $items = app(FeaturedContent::class)->items(FeaturedContent::EVENTS, 'fr', 5);

    expect($items)->toHaveCount(1)
        ->and($items[0])->toMatchArray([
            'key' => $events['listed']->uuid,
            'title' => 'فعالية عامة قادمة',
            'venue_type' => 'on_site',
            'spots_left' => 3,
            'image' => null,
            'url' => '/events',
        ])
        ->and($items[0])->toHaveKeys(['summary', 'date', 'venue'])
        ->and(app(PublicEventsProvider::class)->items('ar', 0))->toHaveCount(1);
});

it('erases a member registrations, frees their seat and exports them', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->update(['capacity' => 1]);
    $waiting = EventRegistration::factory()->waitlisted()->create(['event_id' => $event->id, 'user_id' => $world->alone['a']->id]);
    $eraser = app(EventEraser::class);

    $export = CurrentInstitution::instance()->runUnrestricted(fn (): array => $eraser->exportMember($world->shared['a']));

    expect($export['registrations'])->toHaveCount(1)
        ->and($export['registrations'][0])->toMatchArray(['event' => $event->title, 'status' => 'registered']);

    CurrentInstitution::instance()->runUnrestricted(function () use ($eraser, $world): void {
        $eraser->eraseMember($world->shared['a']);
        $eraser->eraseMember($world->teacher['a']);
    });

    expect(EventRegistration::query()->where('user_id', $world->shared['a']->id)->exists())->toBeFalse()
        ->and($waiting->fresh()->status)->toBe(RegistrationStatus::Registered)
        ->and(Event::withoutGlobalScopes()->find($event->id)?->organizer_id)->toBeNull()
        ->and(User::query()->find($world->teacher['a']->id))->not->toBeNull();
});
