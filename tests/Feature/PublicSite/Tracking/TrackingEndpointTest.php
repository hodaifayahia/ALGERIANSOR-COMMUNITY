<?php

use App\Enums\ConversionEventType;
use App\Models\ConversionEvent;
use App\Settings\PublicSiteSettings;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use App\Support\PublicSite\Tracking\DatabaseConversionRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/*
 * First-party tracking at /_t (contract §7.1, §7.2, P3-H, P3-Q): allowlisted events only, bots dropped, anonymous
 * without consent, a visitor id only with consent, GPC/DNT honoured, silent throttling, never a user id.
 */

const BROWSER_AGENT = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';

function grantedConsent(): string
{
    return config('asr.privacy.analytics_consent_version').':granted';
}

it('records an allowlisted browser event anonymously without consent', function (): void {
    $this->withHeader('User-Agent', BROWSER_AGENT)
        ->postJson('/_t', [
            'event' => 'cta_join',
            'page' => 'home',
            'locale' => 'fr',
            'placement' => 'hero',
            'variant' => 'b',
            'referrer' => 'https://www.Example.org/some/path?q=1',
            'utm_source' => 'facebook',
            'utm_medium' => 'social',
            'utm_campaign' => 'rentree-2026',
            'user_id' => 99,
            'ip' => '1.2.3.4',
        ])
        ->assertNoContent()
        ->assertCookieMissing('asr_vid');

    $event = ConversionEvent::query()->sole();

    expect($event->event)->toBe(ConversionEventType::CtaJoin)
        ->and($event->only(['page', 'locale', 'placement', 'variant', 'visitor_id', 'device', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign']))
        ->toBe([
            'page' => 'home',
            'locale' => 'fr',
            'placement' => 'hero',
            'variant' => 'b',
            'visitor_id' => null,
            'device' => 'mobile',
            'referrer_host' => 'example.org',
            'utm_source' => 'facebook',
            'utm_medium' => 'social',
            'utm_campaign' => 'rentree-2026',
        ]);
});

it('has no column that could hold a user, an IP address or a user agent', function (): void {
    expect(Schema::getColumnListing('conversion_events'))
        ->not->toContain('user_id')
        ->not->toContain('ip_address')
        ->not->toContain('ip')
        ->not->toContain('user_agent');
});

it('refuses events the browser may not report and malformed fields', function (array $payload): void {
    $this->postJson('/_t', $payload)->assertUnprocessable();

    expect(ConversionEvent::query()->count())->toBe(0);
})->with([
    'server event' => [['event' => 'sign_up']],
    'unknown event' => [['event' => 'purchase']],
    'missing event' => [['page' => 'home']],
    'bad placement' => [['event' => 'cta_join', 'placement' => 'Hero Banner!']],
    'bad variant' => [['event' => 'hero_impression', 'variant' => 'c']],
    'bad locale' => [['event' => 'page_view', 'locale' => 'de']],
]);

it('drops bots and prefetches', function (array $headers): void {
    $this->withHeaders($headers)->postJson('/_t', ['event' => 'page_view'])->assertNoContent();

    expect(ConversionEvent::query()->count())->toBe(0);
})->with([
    'crawler' => [['User-Agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)']],
    'lighthouse' => [['User-Agent' => 'Mozilla/5.0 Chrome-Lighthouse']],
    'prefetch' => [['User-Agent' => BROWSER_AGENT, 'Sec-Purpose' => 'prefetch']],
    'legacy prefetch' => [['User-Agent' => BROWSER_AGENT, 'Purpose' => 'prefetch']],
]);

it('sets and stores a visitor id only with consent', function (): void {
    $response = $this->withCredentials()->withUnencryptedCookie('asr_consent', grantedConsent())
        ->withHeader('User-Agent', BROWSER_AGENT)
        ->postJson('/_t', ['event' => 'page_view', 'page' => 'about'])
        ->assertNoContent()
        ->assertCookie('asr_vid');

    $visitor = ConversionEvent::query()->sole()->visitor_id;
    $cookie = collect($response->headers->getCookies())->first(fn ($cookie): bool => $cookie->getName() === 'asr_vid');

    expect(Str::isUuid($visitor))->toBeTrue()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addDays(179)->timestamp);

    // The same visitor keeps the same id.
    $this->withCredentials()->withUnencryptedCookie('asr_consent', grantedConsent())
        ->withCookie('asr_vid', $visitor)
        ->postJson('/_t', ['event' => 'cta_contact'])
        ->assertNoContent();

    expect(ConversionEvent::query()->latest('id')->first()->visitor_id)->toBe($visitor);
});

it('treats Global Privacy Control and Do Not Track as a refusal', function (string $header): void {
    $this->withCredentials()->withUnencryptedCookie('asr_consent', grantedConsent())
        ->withHeader($header, '1')
        ->withHeader('User-Agent', BROWSER_AGENT)
        ->postJson('/_t', ['event' => 'page_view'])
        ->assertNoContent()
        ->assertCookieMissing('asr_vid');

    expect(ConversionEvent::query()->sole()->visitor_id)->toBeNull();
})->with(['Sec-GPC', 'DNT']);

it('ignores a consent given for another version of the notice', function (): void {
    $this->withCredentials()->withUnencryptedCookie('asr_consent', '2020-01:granted')
        ->postJson('/_t', ['event' => 'page_view'])
        ->assertNoContent()
        ->assertCookieMissing('asr_vid');
});

it('expires the identifying cookies once consent is withdrawn', function (): void {
    $this->withCredentials()->withUnencryptedCookie('asr_consent', config('asr.privacy.analytics_consent_version').':denied')
        ->withCookie('asr_vid', (string) Str::uuid())
        ->withCookie('asr_hv', 'a')
        ->postJson('/_t', ['event' => 'page_view'])
        ->assertNoContent()
        ->assertCookieExpired('asr_vid')
        ->assertCookieExpired('asr_hv');

    expect(ConversionEvent::query()->sole()->visitor_id)->toBeNull();
});

it('records nothing while analytics is switched off', function (): void {
    $settings = app(PublicSiteSettings::class);
    $settings->analytics_enabled = false;
    $settings->save();

    $this->postJson('/_t', ['event' => 'page_view'])->assertNoContent();

    expect(ConversionEvent::query()->count())->toBe(0);
});

it('drops excess events silently with a 204', function (): void {
    foreach (range(1, 120) as $attempt) {
        $this->postJson('/_t', ['event' => 'page_view'])->assertNoContent();
    }

    $this->postJson('/_t', ['event' => 'page_view'])->assertNoContent();

    expect(ConversionEvent::query()->count())->toBe(120);
});

it('derives the device class and the referrer host without storing the user agent', function (): void {
    $recorder = new DatabaseConversionRecorder;
    $request = Request::create('https://asr.test/_t');

    expect($recorder->device('Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X)'))->toBe('tablet')
        ->and($recorder->device('Mozilla/5.0 (Linux; Android 14; SM-X710) AppleWebKit/537.36 Safari/537.36'))->toBe('tablet')
        ->and($recorder->device(BROWSER_AGENT))->toBe('mobile')
        ->and($recorder->device('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/133.0'))->toBe('desktop')
        ->and($recorder->device(''))->toBeNull()
        ->and($recorder->referrerHost('https://asr.test/about', $request))->toBeNull()
        ->and($recorder->referrerHost('https://news.example.dz/a?b=c', $request))->toBe('news.example.dz')
        ->and($recorder->referrerHost('not a url', $request))->toBeNull();
});

it('records server events without creating an identifier and never throws', function (): void {
    $request = Request::create('/register', 'POST', server: ['HTTP_USER_AGENT' => BROWSER_AGENT]);
    $request->cookies->set('asr_consent', grantedConsent());

    app(ConversionRecorder::class)->record(ConversionEventType::ApkDownload, $request, ['page' => 'app']);

    expect(ConversionEvent::query()->sole()->only(['page', 'visitor_id']))->toBe(['page' => 'app', 'visitor_id' => null]);

    Schema::drop('conversion_events');

    expect(fn () => app(ConversionRecorder::class)->record(ConversionEventType::ApkDownload, $request))->not->toThrow(Throwable::class);
});
