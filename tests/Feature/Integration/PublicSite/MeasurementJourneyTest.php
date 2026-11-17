<?php

use App\Enums\ConversionEventType;
use App\Enums\HeroExperimentMode;
use App\Filament\Admin\Pages\ConversionFunnel;
use App\Models\ConversionEvent;
use App\Models\Department;
use App\Settings\PublicSiteSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Integration\PublicSite\Support\PublicSiteJourney;
use Tests\Feature\Integration\Support\Journey;

/*
 * Phase 3 measurement and locale journeys (contract §13.1 Integrator): first-party tracking from a page view to a
 * registration and the funnel report (T6), the A/B split reported per variant (T6 + T2), and the locale URLs with
 * their canonical, hreflang alternates and sitemap entries (Core + T6).
 */

const JOURNEY_BROWSER = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

beforeEach(function (): void {
    Sleep::fake();
    Notification::fake();
    PublicSiteJourney::seedSite();
    $this->department = Department::factory()->create();
});

/**
 * Sends a tracking event as a consented browser with its own visitor id.
 *
 * @param  array<string, mixed>  $payload
 */
function trackAs(string $visitor, array $payload): void
{
    test()->withHeader('User-Agent', JOURNEY_BROWSER)
        ->withCredentials()
        ->withUnencryptedCookie('asr_consent', config('asr.privacy.analytics_consent_version').':granted')
        ->withCookie('asr_vid', $visitor)
        ->postJson('/_t', $payload)
        ->assertNoContent();
}

/**
 * Registers a student as a consented browser (visitor id, optionally the hero variant cookie), then signs out.
 *
 * @param  array<string, string>  $cookies
 */
function registerAs(Department $department, string $email, string $studentId, array $cookies): void
{
    $request = test()->withHeader('User-Agent', JOURNEY_BROWSER)
        ->withUnencryptedCookie('asr_consent', config('asr.privacy.analytics_consent_version').':granted');

    foreach ($cookies as $name => $value) {
        $request->withCookie($name, $value);
    }

    $request->post(route('register.store'), Journey::registration($department, ['email' => $email, 'student_id' => $studentId]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    Journey::signOut();
    test()->flushSession();
}

/**
 * @return array<string, mixed>
 */
function todaysFunnel(): array
{
    Cache::flush();

    return ConversionFunnel::report(CarbonImmutable::today(), CarbonImmutable::today()->endOfDay());
}

it('counts a visit, a "join" click and the registration it led to in the funnel report', function (): void {
    $visitor = (string) Str::uuid();

    trackAs($visitor, ['event' => 'page_view', 'page' => 'home', 'locale' => 'ar']);
    trackAs($visitor, ['event' => 'cta_join', 'page' => 'home', 'locale' => 'ar', 'placement' => 'hero', 'variant' => 'a']);
    registerAs($this->department, 'funnel.student@univ-ghardaia.dz', '202447009001', ['asr_vid' => $visitor]);

    $signUp = ConversionEvent::query()->where('event', ConversionEventType::SignUp->value)->sole();

    expect($signUp->visitor_id)->toBe($visitor)
        ->and($signUp->getAttributes())->not->toHaveKey('user_id');

    $join = collect(todaysFunnel()['join'])->pluck('value', 'key')->all();

    expect($join)->toBe(['page_views' => 1, 'cta_join' => 1, 'sign_ups' => 1, 'activated' => 0]);
});

it('reports the hero split per variant, attributing sign-ups by variant cookie or consented visitor id', function (): void {
    $settings = app(PublicSiteSettings::class);
    $settings->hero_experiment_mode = HeroExperimentMode::Split->value;
    $settings->save();

    $first = (string) Str::uuid();
    $second = (string) Str::uuid();

    trackAs($first, ['event' => 'hero_impression', 'page' => 'home', 'locale' => 'ar', 'variant' => 'a']);
    trackAs($first, ['event' => 'cta_join', 'page' => 'home', 'locale' => 'ar', 'placement' => 'hero', 'variant' => 'a']);
    trackAs($second, ['event' => 'hero_impression', 'page' => 'home', 'locale' => 'ar', 'variant' => 'b']);

    // The first visitor still carries the variant cookie; the second has none (test cookies persist between requests,
    // so it is blanked) and is attributed through their last impression.
    registerAs($this->department, 'variant.a@univ-ghardaia.dz', '202447009002', ['asr_vid' => $first, 'asr_hv' => 'a']);
    registerAs($this->department, 'variant.b@univ-ghardaia.dz', '202447009003', ['asr_vid' => $second, 'asr_hv' => '']);

    expect(todaysFunnel()['ab'])->toBe([
        'a' => ['impressions' => 1, 'joins' => 1, 'ctr' => 100.0, 'sign_ups' => 1],
        'b' => ['impressions' => 1, 'joins' => 0, 'ctr' => 0.0, 'sign_ups' => 1],
    ]);
});

it('keeps canonical, hreflang and the sitemap consistent through a locale switch', function (): void {
    $alternates = fn (): array => [
        ['hreflang' => 'ar', 'href' => url('/about')],
        ['hreflang' => 'fr', 'href' => url('/fr/about')],
        ['hreflang' => 'en', 'href' => url('/en/about')],
        ['hreflang' => 'x-default', 'href' => url('/about')],
    ];

    $this->get('/fr/about')
        ->assertOk()
        ->assertSee('<html lang="fr" dir="ltr">', false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.canonical', url('/fr/about'))
            ->where('seo.alternates', $alternates()));

    // The switcher keeps the same page in the chosen language.
    $this->withHeader('Referer', url('/fr/about'))
        ->get(route('locale.switch', ['locale' => 'ar']))
        ->assertRedirect(url('/about'));

    $this->get('/about')
        ->assertOk()
        ->assertSee('<html lang="ar" dir="rtl">', false)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.canonical', url('/about'))
            ->where('seo.alternates', $alternates()));

    $sitemap = (string) $this->get('/sitemap.xml')->assertOk()->getContent();

    foreach ($alternates() as $alternate) {
        expect($sitemap)->toContain('<loc>'.$alternate['href'].'</loc>')
            ->toContain('hreflang="'.$alternate['hreflang'].'" href="'.$alternate['href'].'"');
    }
});

it('serves robots.txt from the application, never from a static file that would shadow the route', function (): void {
    // A web server serves public/ first: a static robots.txt would hide the generated rules (contract §5.5).
    expect(file_exists(public_path('robots.txt')))->toBeFalse();

    $this->get('/robots.txt')->assertOk()->assertSee('User-agent: *');
});
