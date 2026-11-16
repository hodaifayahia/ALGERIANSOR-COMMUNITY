<?php

namespace App\Http\Middleware;

use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Shared\Pages\Privacy;
use App\Filament\Shared\Pages\Security;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Panel;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Teacher and student panels (after Filament's Authenticate): until `onboarded_at` is set, members
 * are sent to the Onboarding page. Profile, security, privacy, onboarding, logout and the e-mail change
 * confirmation (and block) links stay reachable.
 */
class EnsureOnboardingIsComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->needsOnboarding()) {
            return $next($request);
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        if ($request->routeIs(...static::reachableRouteNames($panel))) {
            return $next($request);
        }

        // Landing on the dashboard right after signing in needs no explanation; any other page does.
        if (! $request->routeIs($panel->generateRouteName('pages.dashboard'))) {
            Notification::make()
                ->title(__('asr.access.onboarding_required'))
                ->info()
                ->send();
        }

        return redirect()->to(Onboarding::getUrl(panel: $panel->getId()));
    }

    /**
     * The routes a member can open before finishing the onboarding.
     *
     * @return list<string>
     */
    public static function reachableRouteNames(Panel $panel): array
    {
        return [
            Onboarding::getRouteName($panel),
            Security::getRouteName($panel),
            Privacy::getRouteName($panel),
            $panel->generateRouteName('auth.profile'),
            $panel->generateRouteName('auth.logout'),
            $panel->generateRouteName('auth.email-change-verification.verify'),
            $panel->generateRouteName('auth.email-change-verification.block-verification'),
        ];
    }
}
