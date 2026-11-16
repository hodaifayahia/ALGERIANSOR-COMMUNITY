<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use STS\FilamentImpersonate\ImpersonateManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the interface locale of the request (web group and every panel, right after StartSession):
 * the signed-in member's preference, then the visitor's session choice, then the browser's
 * `Accept-Language`, then the application default (Arabic).
 *
 * While an administrator impersonates a member, the session choice comes first: the language switcher
 * then only writes the session (LocaleController), so the administrator reads the member's screens in
 * the language they pick without changing the member's preference.
 *
 * Sets the application locale and the Carbon locale (Algerian Arabic month names for `ar`).
 * Filament switches the panels to RTL by itself for Arabic.
 */
class SetLocale
{
    /**
     * Session key holding a visitor's language choice (written by LocaleController).
     */
    public const string SESSION_KEY = 'locale';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = static::resolve($request);

        // App::setLocale() lets Carbon's Laravel provider switch Carbon to the bare language code,
        // so the regional Carbon locale (ar_DZ) is applied afterwards.
        App::setLocale($locale->value);
        Carbon::setLocale($locale->carbonLocale());

        return $next($request);
    }

    public static function resolve(Request $request): Locale
    {
        $sessionLocale = static::sessionLocale($request);

        if ($sessionLocale !== null && static::isImpersonating($request)) {
            return $sessionLocale;
        }

        $user = $request->user();

        if ($user instanceof User && $user->locale instanceof Locale) {
            return $user->locale;
        }

        return $sessionLocale
            ?? Locale::fromAcceptLanguage($request->header('Accept-Language'))
            ?? Locale::default();
    }

    /**
     * Whether the signed-in member is being impersonated (stechstudio/filament-impersonate keeps the
     * administrator's id in the session): language choices made then belong to the administrator.
     */
    public static function isImpersonating(Request $request): bool
    {
        return $request->hasSession() && $request->session()->has(ImpersonateManager::SESSION_KEY);
    }

    /**
     * The supported language stored in the session, if any.
     */
    protected static function sessionLocale(Request $request): ?Locale
    {
        $value = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return is_string($value) ? Locale::tryFrom($value) : null;
    }
}
