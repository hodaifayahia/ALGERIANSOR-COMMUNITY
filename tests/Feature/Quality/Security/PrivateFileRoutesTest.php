<?php

use App\Models\User;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Review of the private file and document routes (Phase 9 contract §7.3): signed-in members only, throttled, and an
 * unknown or foreign identifier answers 404 (nothing about another member's or institution's records leaks).
 */

dataset('private routes', [
    'community files' => ['community.files.show', 'media', 'throttle:community-files'],
    'message files' => ['messaging.files.show', 'media', 'throttle:messaging-files'],
    'announcement files' => ['announcements.files.show', 'media', 'throttle:announcement-files'],
    'project files' => ['projects.files.show', 'media', 'throttle:project-files'],
    'incubator files' => ['incubator.files.show', 'media', 'throttle:incubator-files'],
    'talent files' => ['talents.files.show', 'media', 'throttle:talent-files'],
    'agreement files' => ['agreements.files.show', 'media', 'throttle:agreement-files'],
    'attendance export' => ['events.attendance', 'event', 'throttle:10,1'],
    'certificate print' => ['certificates.print', 'certificate', 'throttle:30,1'],
    'ticket check-in' => ['events.check-in', 'code', 'throttle:120,1'],
]);

function privateRouteUrl(string $name, string $parameter, ?string $value = null): string
{
    $value ??= $parameter === 'code' ? Str::random(32) : (string) Str::uuid();

    return route($name, [$parameter => $value]);
}

it('requires a signed-in member and a throttle', function (string $name, string $parameter, string $throttle): void {
    /** @var RoutingRoute $route */
    $route = Route::getRoutes()->getByName($name);

    expect($route->gatherMiddleware())->toContain('web', 'auth', $throttle);

    get(privateRouteUrl($name, $parameter))->assertRedirect(route('login'));
})->with('private routes');

it('answers 404 for an unknown identifier', function (string $name, string $parameter): void {
    actingAs(User::factory()->student()->create());

    get(privateRouteUrl($name, $parameter))->assertNotFound();
})->with('private routes');

it('hides another institution\'s documents behind 404', function (): void {
    $world = QualityWorld::create();

    actingAs($world->admin['b']);
    get(privateRouteUrl('events.attendance', 'event', $world->event['a']->uuid))->assertNotFound();
    get(privateRouteUrl('events.check-in', 'code', $world->registration['a']->ticket_code))->assertNotFound();

    actingAs($world->member['b']);
    get(privateRouteUrl('certificates.print', 'certificate', $world->certificate['a']->uuid))->assertNotFound();

    actingAs($world->member['a']);
    get(privateRouteUrl('certificates.print', 'certificate', $world->certificate['a']->uuid))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('serves the sitemap and robots.txt cacheable and without cookies', function (string $uri): void {
    $response = get($uri)->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('public', 'max-age=3600')
        ->and($response->headers->get('ETag'))->not->toBeNull()
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');

    get($uri, ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
})->with(['/sitemap.xml', '/robots.txt']);

it('keeps HTML pages private', function (): void {
    expect(get('/')->headers->get('Cache-Control'))->not->toContain('public');
});
