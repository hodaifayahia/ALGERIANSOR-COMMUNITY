<?php

use App\Enums\ConversionEventType;
use App\Enums\HeroExperimentMode;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Models\ConversionEvent;
use App\Models\User;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\PublicPageBuilder;
use App\Support\PublicSite\Tracking\HeroVariantResolver;
use Database\Seeders\PublicSiteSeeder;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/*
 * Hero A/B variant (contract §7.4) and the sign-up conversion listener (§7.2, P3-Q).
 */

function heroSettings(HeroExperimentMode $mode, string $active = 'a'): void
{
    $settings = app(PublicSiteSettings::class);
    $settings->hero_experiment_mode = $mode->value;
    $settings->hero_active_variant = $active;
    $settings->save();
}

function consentedRequest(array $cookies = []): Request
{
    $request = Request::create('/');
    $request->cookies->set('asr_consent', config('asr.privacy.analytics_consent_version').':granted');

    foreach ($cookies as $name => $value) {
        $request->cookies->set($name, $value);
    }

    return $request;
}

it('shows the active variant to everyone in single mode', function (string $variant): void {
    heroSettings(HeroExperimentMode::Single, $variant);

    foreach (range(1, 5) as $view) {
        expect(app(HeroVariantResolver::class)->resolve(Request::create('/')))->toBe($variant);
    }

    expect(Cookie::getQueuedCookies())->toBe([]);
})->with(['a', 'b']);

it('draws a variant on every view without consent and remembers nothing', function (): void {
    heroSettings(HeroExperimentMode::Split);

    $variants = collect(range(1, 60))->map(fn (): string => app(HeroVariantResolver::class)->resolve(Request::create('/')))->unique()->sort()->values();

    expect($variants->all())->toBe(['a', 'b'])
        ->and(Cookie::getQueuedCookies())->toBe([]);
});

it('keeps a consented visitor on the same variant for 30 days', function (): void {
    heroSettings(HeroExperimentMode::Split);

    $variant = app(HeroVariantResolver::class)->resolve(consentedRequest());
    $queued = Cookie::queued('asr_hv');

    expect($queued)->not->toBeNull()
        ->and($queued->getValue())->toBe($variant)
        ->and($queued->getExpiresTime())->toBeGreaterThan(now()->addDays(29)->timestamp)
        ->and($queued->isHttpOnly())->toBeTrue();

    foreach (range(1, 10) as $view) {
        expect(app(HeroVariantResolver::class)->resolve(consentedRequest(['asr_hv' => $variant])))->toBe($variant);
    }
});

it('serves the home page with the resolved variant', function (): void {
    heroSettings(HeroExperimentMode::Single, 'b');
    $this->seed(PublicSiteSeeder::class);

    $this->get('/')->assertOk()->assertCookieMissing('asr_hv');

    expect(Cache::has(PublicPageBuilder::cacheKey(
        PublicPageKey::Home,
        Locale::Ar,
        'b',
    )))->toBeTrue();
});

it('records an anonymous sign-up without reading the user', function (): void {
    $user = User::factory()->student()->create();

    event(new Registered($user));

    $event = ConversionEvent::query()->sole();

    expect($event->event)->toBe(ConversionEventType::SignUp)
        ->and($event->visitor_id)->toBeNull()
        ->and($event->variant)->toBeNull()
        ->and($event->getAttributes())->not->toHaveKey('user_id');
});

it('keeps the variant and visitor id of a consented sign-up', function (): void {
    $visitor = (string) Str::uuid();
    $request = consentedRequest(['asr_hv' => 'b', 'asr_vid' => $visitor]);
    $this->app->instance('request', $request);

    event(new Registered(User::factory()->student()->create()));

    expect(ConversionEvent::query()->sole()->only(['event', 'variant', 'visitor_id']))->toBe([
        'event' => ConversionEventType::SignUp,
        'variant' => 'b',
        'visitor_id' => $visitor,
    ]);
});

it('ignores the variant and visitor cookies without consent', function (): void {
    $request = Request::create('/register', 'POST');
    $request->cookies->set('asr_hv', 'a');
    $request->cookies->set('asr_vid', (string) Str::uuid());
    $this->app->instance('request', $request);

    event(new Registered(User::factory()->student()->create()));

    expect(ConversionEvent::query()->sole()->only(['variant', 'visitor_id']))->toBe(['variant' => null, 'visitor_id' => null]);
});
