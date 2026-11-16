<?php

use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveCurrentInstitution;
use App\Http\Middleware\ServePublicPagesPlatformWide;
use App\Http\Middleware\SetLocale;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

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

        // `institution`: future API route groups, placed after auth:sanctum. `institution.public`: every public
        // page runs unrestricted, whatever the visitor's auth state (ADR-041, D20).
        $middleware->alias([
            'institution' => ResolveCurrentInstitution::class,
            'institution.public' => ServePublicPagesPlatformWide::class,
        ]);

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
    })->create();
