<?php

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

/*
 * Security headers and session cookie defaults (Phase 9 contract §7.1, §7.2, ADR P9-F).
 */

/**
 * @return array<string, string>
 */
function expectedSecurityHeaders(): array
{
    return [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
        'Cross-Origin-Opener-Policy' => 'same-origin',
    ];
}

function runSecurityHeaders(Request $request, ?Response $response = null): Response
{
    return app(SecurityHeaders::class)->handle($request, fn (): Response => $response ?? new Response('ok'));
}

it('sends the security headers on public, panel and API responses', function (): void {
    $member = User::factory()->student()->create();

    $token = $member->createToken('Pixel', ['mobile'], now()->addDay())->plainTextToken;

    $responses = [
        // Guests first: the guards remember the member authenticated by a later request.
        'api-unauthorized' => getJson('/api/v1/me')->assertUnauthorized(),
        'panel-guest-redirect' => get('/student')->assertRedirect(),
        'public' => get('/'),
        'api' => getJson('/api/v1/me', ['Authorization' => 'Bearer '.$token])->assertOk(),
        'api-validation' => postJson('/api/v1/tokens', [])->assertUnprocessable(),
        'panel' => actingAs($member)->get('/student'),
    ];

    foreach ($responses as $label => $response) {
        foreach (expectedSecurityHeaders() as $name => $value) {
            expect($response->headers->get($name))->toBe($value, "{$label}: {$name}");
        }

        expect($response->headers->get('Content-Security-Policy'))
            ->toContain("default-src 'self'", "frame-ancestors 'self'", "object-src 'none'")
            ->and($response->headers->has('Strict-Transport-Security'))->toBeFalse();
    }
});

it('builds a first-party content security policy', function (): void {
    $policy = app(SecurityHeaders::class)->contentSecurityPolicy();

    expect($policy)->not->toMatch('#https?://#')
        ->and($policy)->not->toContain('*')
        ->and(explode('; ', $policy))->toHaveCount(count(config('asr.security.csp')));
});

it('adds the Vite dev server origin in the local environment only', function (): void {
    $hot = tempnam(sys_get_temp_dir(), 'hot');
    file_put_contents($hot, 'http://[::1]:5173');
    $this->withVite();
    Vite::useHotFile($hot);

    try {
        expect(app(SecurityHeaders::class)->contentSecurityPolicy())->not->toContain('5173');

        app()->instance('env', 'local');
        $policy = app(SecurityHeaders::class)->contentSecurityPolicy();

        expect($policy)->toContain("script-src 'self' 'unsafe-inline' 'unsafe-eval' http://[::1]:5173")
            ->toContain('ws://[::1]:5173')
            ->and(preg_match_all('#(?:https?|wss?)://([^\s;]+)#', $policy, $hosts))->toBeGreaterThan(0)
            ->and(array_unique($hosts[1]))->toBe(['[::1]:5173']);
    } finally {
        app()->instance('env', 'testing');
        @unlink($hot);
    }
});

it('sends HSTS only in production over HTTPS', function (): void {
    expect(runSecurityHeaders(Request::create('https://localhost/'))->headers->has('Strict-Transport-Security'))->toBeFalse();

    app()->instance('env', 'production');

    try {
        expect(runSecurityHeaders(Request::create('http://localhost/'))->headers->has('Strict-Transport-Security'))->toBeFalse()
            ->and(runSecurityHeaders(Request::create('https://localhost/'))->headers->get('Strict-Transport-Security'))
            ->toBe('max-age=31536000; includeSubDomains');
    } finally {
        app()->instance('env', 'testing');
    }
});

it('never overwrites a header the response already set', function (): void {
    $preset = new Response('file', 200, [
        'Content-Security-Policy' => "default-src 'none'",
        'X-Frame-Options' => 'DENY',
    ]);

    $response = runSecurityHeaders(Request::create('/'), $preset);

    expect($response->headers->get('Content-Security-Policy'))->toBe("default-src 'none'")
        ->and($response->headers->get('X-Frame-Options'))->toBe('DENY')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('makes the session cookie secure by default in production only', function (): void {
    $saved = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null, getenv('APP_ENV')];
    $secureOverride = $_SERVER['SESSION_SECURE_COOKIE'] ?? $_ENV['SESSION_SECURE_COOKIE'] ?? getenv('SESSION_SECURE_COOKIE');

    if ($secureOverride !== false && $secureOverride !== null) {
        $this->markTestSkipped('SESSION_SECURE_COOKIE is set in this environment.');
    }

    $load = function (string $environment): array {
        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = $environment;
        putenv('APP_ENV='.$environment);

        return require config_path('session.php');
    };

    try {
        expect($load('production')['secure'])->toBeTrue()
            ->and($load('local')['secure'])->toBeFalse()
            ->and($load('production')['http_only'])->toBeTrue()
            ->and($load('production')['same_site'])->toBe('lax');
    } finally {
        [$_SERVER['APP_ENV'], $_ENV['APP_ENV']] = [$saved[0], $saved[1]];
        putenv($saved[2] === false ? 'APP_ENV' : 'APP_ENV='.$saved[2]);
    }

    expect(config('sanctum.expiration'))->toBeNull()
        ->and(config('sanctum.guard'))->toBe(['web']);
});
