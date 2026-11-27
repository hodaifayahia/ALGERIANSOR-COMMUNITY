<?php

namespace App\Http\Middleware;

use App\Enums\Locale;
use App\Models\User;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use App\Support\Brand\BrandAssets;
use App\Support\Brand\IllustratedAvatars;
use App\Support\PublicSite\SiteChrome;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inertia root view and shared props of the public site and the account pages (contract §5):
 *
 * - `app`: site name, short name, tagline, locale, direction and the language switcher links;
 * - `auth.user`: the signed-in member (or null), with their institution (`uuid`, `name`, `short_name` in the current
 *   language; null for national administrators and partners);
 * - `flash`: `success`, `error` and `status` messages from the session;
 * - `branding`: logo URLs and brand colours (BrandingSettings);
 * - `site`: the public site chrome (Phase 3 contract §4.4, App\Support\PublicSite\SiteChrome).
 *
 * Every shared prop is a lazy closure and reads the settings fail-safe (defaults when the store is missing).
 * Inertia visits redirected to a Filament panel (or `/dashboard`, which redirects to one) get an Inertia
 * location response, so the browser loads the panel as a full page.
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $response = parent::handle($request, $next);

        if (
            $request->header(Header::INERTIA)
            && $response instanceof RedirectResponse
            && $this->leavesInertia($request, $response->getTargetUrl())
        ) {
            return Inertia::location($response->getTargetUrl());
        }

        return $response;
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'app' => fn (): array => $this->appProps(),
            'auth' => fn (): array => ['user' => $this->userProps($request)],
            'flash' => fn (): array => $this->flashProps($request),
            'branding' => fn (): array => $this->brandingProps(),
            'site' => fn (): array => app(SiteChrome::class)->toArray($request, app()->getLocale()),
        ];
    }

    /**
     * @return array{name: string, short_name: string, tagline: string, locale: string, direction: string, locales: list<array{code: string, native_name: string, direction: string, url: string}>}
     */
    protected function appProps(): array
    {
        $locale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();
        $general = GeneralSettings::resolveSafely();
        $translated = fn (string $property): string => $general !== null
            ? $general->translated($property)
            : GeneralSettings::translatedOrDefault($property);

        return [
            'name' => $translated('site_name'),
            'short_name' => $translated('site_short_name'),
            'tagline' => $translated('tagline'),
            'locale' => $locale->value,
            'direction' => $locale->direction(),
            'locales' => array_map(fn (Locale $option): array => [
                'code' => $option->value,
                'native_name' => $option->nativeName(),
                'direction' => $option->direction(),
                'url' => route('locale.switch', ['locale' => $option->value]),
            ], Locale::cases()),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function userProps(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        // The relation is unscoped (BelongsToInstitution::institution()): a member always sees their own institution.
        $institution = $user->loadMissing('institution')->institution;

        return [
            'uuid' => $user->uuid,
            'name' => $user->name,
            'name_ar' => $user->name_ar,
            'display_name' => $user->display_name,
            'initials' => $user->initials,
            'email' => $user->email,
            // The photo, or else the member's illustrated avatar: the account pages always have a picture to show.
            'avatar_url' => $user->getFilamentAvatarUrl() ?? IllustratedAvatars::urlFor($user),
            'role' => $user->primaryRole()?->value,
            'home_url' => $user->homeUrl(),
            'email_verified' => $user->hasVerifiedEmail(),
            'status' => $user->status->value,
            'institution' => $institution === null ? null : [
                'uuid' => $institution->uuid,
                'name' => (string) $institution->name,
                'short_name' => filled($institution->short_name) ? (string) $institution->short_name : null,
            ],
        ];
    }

    /**
     * @return array{success: string|null, error: string|null, status: string|null}
     */
    protected function flashProps(Request $request): array
    {
        $read = function (string $key) use ($request): ?string {
            $value = $request->hasSession() ? $request->session()->get($key) : null;

            return is_string($value) && $value !== '' ? $value : null;
        };

        return [
            'success' => $read('success'),
            'error' => $read('error'),
            'status' => $read('status'),
        ];
    }

    /**
     * Custom logos come from GeneralSettings (public disk), the bundled ones from public/images/brand
     * (both through BrandAssets, shared with the panels); `dark` is null when no dedicated dark logo exists
     * (the light logo is then shown on a light plate in dark mode).
     *
     * @return array{logo: array{src: string, webp: string|null, dark: string|null}, colors: array{primary: string, secondary: string, accent: string}}
     */
    protected function brandingProps(): array
    {
        $customLogo = BrandAssets::customLogoUrl();
        $color = fn (string $property): string => (string) BrandingSettings::valueOrDefault($property);

        return [
            'logo' => [
                'src' => $customLogo ?? asset(BrandAssets::LOGO_PNG),
                'webp' => $customLogo === null ? asset(BrandAssets::LOGO_WEBP) : null,
                'dark' => BrandAssets::customDarkLogoUrl(),
            ],
            'colors' => [
                'primary' => $color('primary_color'),
                'secondary' => $color('secondary_color'),
                'accent' => $color('accent_color'),
            ],
        ];
    }

    /**
     * Whether a redirect target is not an Inertia page of this site: another host, a Filament panel, or
     * `/dashboard` (which forwards to a panel).
     */
    protected function leavesInertia(Request $request, string $targetUrl): bool
    {
        $host = parse_url($targetUrl, PHP_URL_HOST);

        if (is_string($host) && $host !== $request->getHost()) {
            return true;
        }

        $path = '/'.trim((string) parse_url($targetUrl, PHP_URL_PATH), '/');

        $paths = ['/'.trim((string) parse_url(route('dashboard'), PHP_URL_PATH), '/')];

        foreach (Filament::getPanels() as $panel) {
            $paths[] = '/'.trim($panel->getPath(), '/');
        }

        foreach ($paths as $leavingPath) {
            if ($leavingPath !== '/' && ($path === $leavingPath || str_starts_with($path, $leavingPath.'/'))) {
                return true;
            }
        }

        return false;
    }
}
