<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use App\Support\PublicSite\LocalizedUrl;
use Closure;
use Illuminate\Http\Request;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * `public.preferred-locale` (contract P3-A, §4.2), on the unprefixed (Arabic) public pages only.
 *
 * When the visitor made an explicit choice of French or English (the language chosen while impersonating, a
 * member's saved locale, or the session locale written by the switcher or a previous public page), GET and HEAD
 * requests are redirected (302) to the same page in that language, query string kept. Never from
 * `Accept-Language`: crawlers and first-time visitors stay on the Arabic URL. Inertia partial reloads are left alone.
 */
class RedirectToPreferredLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        if ($request->headers->has(Header::PARTIAL_COMPONENT)) {
            return $next($request);
        }

        $preferred = $this->explicitPreference($request);

        if ($preferred === null || $preferred === Locale::Ar) {
            return $next($request);
        }

        $target = LocalizedUrl::forRoute($request->route(), $preferred);

        if ($target === null) {
            return $next($request);
        }

        $query = $request->getQueryString();

        return redirect()->to($query === null || $query === '' ? $target : $target.'?'.$query, 302);
    }

    /**
     * The visitor's explicit language choice, never inferred from the browser.
     */
    protected function explicitPreference(Request $request): ?Locale
    {
        $session = $request->hasSession() ? $request->session()->get(SetLocale::SESSION_KEY) : null;
        $sessionLocale = is_string($session) ? Locale::tryFrom($session) : null;

        if ($sessionLocale !== null && SetLocale::isImpersonating($request)) {
            return $sessionLocale;
        }

        $user = $request->user();

        if ($user instanceof User && $user->locale instanceof Locale) {
            return $user->locale;
        }

        return $sessionLocale;
    }
}
