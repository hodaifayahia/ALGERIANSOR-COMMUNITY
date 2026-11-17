<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\PublicSite\LocalizedUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * `GET /locale/{locale}` (`locale.switch`): stores the visitor's language choice in the session and,
 * for a signed-in member, as their preference; then goes back to the page they came from. While an
 * administrator impersonates the member, the choice stays in the session: it is the administrator's,
 * so the member's preference (panels, notifications, e-mails) and their activity log are left alone.
 *
 * Only pages of this site are valid targets (no open redirect through a forged Referer). Inertia visits
 * get a full page visit, so the root view is rendered again with the new `lang` and `dir`.
 */
class LocaleController extends Controller
{
    public function __invoke(Request $request, Locale $locale): Response
    {
        $request->session()->put(SetLocale::SESSION_KEY, $locale->value);

        $user = $request->user();

        if ($user instanceof User && ! SetLocale::isImpersonating($request)) {
            $user->update(['locale' => $locale]);
        }

        // A localized public page goes back in the chosen language (`/fr/about` → `/en/about`, Phase 3 P3-A).
        return Inertia::location(LocalizedUrl::swap($this->previousUrl($request), $locale));
    }

    /**
     * The `Referer`, else the previous URL recorded in the session, when it is a page of this site
     * other than a language switch; the home page otherwise.
     */
    protected function previousUrl(Request $request): string
    {
        $origin = $request->getSchemeAndHttpHost();

        $candidates = [
            $request->headers->get('referer'),
            $request->session()->previousUrl(),
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || ($candidate !== $origin && ! Str::startsWith($candidate, $origin.'/'))) {
                continue;
            }

            $path = (string) parse_url($candidate, PHP_URL_PATH);

            if (Str::startsWith(Str::start($path, '/'), '/locale/')) {
                continue;
            }

            return $candidate;
        }

        return url('/');
    }
}
