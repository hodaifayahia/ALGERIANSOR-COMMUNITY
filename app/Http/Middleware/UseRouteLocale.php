<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * `public.locale:<code>` (contract P3-A, §4.2): on localized public pages the URL decides the locale.
 *
 * Before writing anything it computes the language suggestion (the `Accept-Language` best match when it differs from
 * the URL's locale and the visitor has made no choice yet) and stores it as the request attribute
 * `asr.suggested_locale` (shown by the layout as a dismissible link). Then it sets the application and Carbon
 * locales and, for guests only, records the locale in the session: visiting a public page in a language is an
 * explicit choice. A member's saved preference is never written here.
 */
class UseRouteLocale
{
    public const string SUGGESTION_ATTRIBUTE = 'asr.suggested_locale';

    public function handle(Request $request, Closure $next, string $code = 'ar'): Response
    {
        $locale = Locale::tryFrom($code) ?? Locale::default();
        $hasSession = $request->hasSession();
        $sessionHadLocale = $hasSession && is_string($request->session()->get(SetLocale::SESSION_KEY));

        if (! $sessionHadLocale && ! $request->user() instanceof User) {
            $browser = Locale::fromAcceptLanguage($request->header('Accept-Language'));

            if ($browser !== null && $browser !== $locale) {
                $request->attributes->set(self::SUGGESTION_ATTRIBUTE, $browser->value);
            }
        }

        App::setLocale($locale->value);
        Carbon::setLocale($locale->carbonLocale());

        if ($hasSession && ! $request->user() instanceof User) {
            $request->session()->put(SetLocale::SESSION_KEY, $locale->value);
        }

        return $next($request);
    }
}
