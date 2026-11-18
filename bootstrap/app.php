<?php

use App\Http\Controllers\PublicSite\NewsletterController;
use App\Http\Middleware\AddRobotsTag;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RedirectToPreferredLocale;
use App\Http\Middleware\ResolveCurrentInstitution;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServePublicPagesPlatformWide;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\UseRouteLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            ResolveCurrentInstitution::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Security headers on API responses too (Phase 9 contract §7.1); the panels add it to their own stack.
        // Prepended so the 401/302/429 responses of route middleware (auth, throttle) carry them as well.
        $middleware->api(prepend: [SecurityHeaders::class]);
        // API messages follow the request's Accept-Language (docs/api.md, QA-004); no session: Arabic by default.
        $middleware->api(append: [SetLocale::class]);

        // Outermost, so redirects of route middleware (auth, signed) are noindex too (Phase 3 contract §4.2).
        $middleware->web(prepend: [AddRobotsTag::class, SecurityHeaders::class]);

        // `institution`: future API route groups, placed after auth:sanctum. `institution.public`: every public
        // page runs unrestricted, whatever the visitor's auth state (ADR-041, D20). `public.locale` and
        // `public.preferred-locale`: localized public pages (Phase 3 P3-A).
        $middleware->alias([
            'institution' => ResolveCurrentInstitution::class,
            'institution.public' => ServePublicPagesPlatformWide::class,
            'public.locale' => UseRouteLocale::class,
            'public.preferred-locale' => RedirectToPreferredLocale::class,
        ]);

        // The analytics consent cookie is written by the browser (resources/js/lib/tracking.ts), so it is not
        // encrypted. One-click unsubscribe POSTs (RFC 8058) carry no CSRF token: the URL signature protects them.
        $middleware->encryptCookies(except: ['asr_consent']);
        $middleware->preventRequestForgery(except: ['newsletter/unsubscribe/*']);

        // The panels have no Filament login page: guests go to Fortify's login.
        $middleware->redirectGuestsTo(fn (): string => route('login'));

        // Route middleware is sorted by priority, which would otherwise move Filament's Authenticate
        // (an AuthenticatesRequests middleware) ahead of the panel access check.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EnsureUserCanAccessPanel::class,
        );

        // Links built during a request (password resets, e-mail verification) use its Host header, so outside the
        // local and testing environments any host other than the APP_URL host is answered with 400. Subdomains are
        // not trusted (no domain routes) and an APP_URL without a host trusts none. The pattern is a closure because
        // this callback runs before the configuration is loaded.
        $middleware->trustHosts(
            at: fn (): array => ['^'.preg_quote((string) parse_url((string) config('app.url'), PHP_URL_HOST)).'$'],
            subdomains: false,
        );

        // Production runs PHP-FPM behind Nginx on the same host, so only loopback proxies are trusted
        // (campus clients on private ranges must not be able to spoof their address). A load balancer on
        // another host must be added here. X-Forwarded-Host is not trusted, so a proxy cannot replace the
        // Host header checked above.
        $middleware->trustProxies(
            at: ['127.0.0.1', '::1'],
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A tampered or expired newsletter link opens the explanatory status page (still 403), not the bare error
        // page (Phase 3 contract §8.2). POSTs keep the plain 403.
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            if (! $request->isMethod('GET') || ! $request->is('newsletter/*')) {
                return null;
            }

            return NewsletterController::status('invalid')->toResponse($request)->setStatusCode(403);
        });
    })->create();
