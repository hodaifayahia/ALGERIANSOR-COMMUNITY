<?php

namespace App\Http\Middleware;

use App\Filament\Shared\Pages\Security;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panel (after Filament's Authenticate): while `asr.security.admin_two_factor_required` is on,
 * administrators without confirmed two-factor authentication can only open the Security page
 * (to set it up) and sign out; every other admin page redirects to the Security page.
 */
class EnsureTwoFactorIsConfigured
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! static::isRequiredFor($user) || static::hasConfirmedTwoFactor($user)) {
            return $next($request);
        }

        $panel = Filament::getCurrentOrDefaultPanel();

        if ($request->routeIs(Security::getRouteName($panel), $panel->generateRouteName('auth.logout'))) {
            return $next($request);
        }

        Notification::make()
            ->title(__('asr.access.two_factor_required'))
            ->warning()
            ->send();

        return redirect()->to(Security::getUrl(panel: $panel->getId()));
    }

    /**
     * Two-factor authentication is mandatory for administrators (spec §5.1), unless switched off
     * for local development with ASR_ADMIN_2FA_REQUIRED=false.
     */
    public static function isRequiredFor(User $user): bool
    {
        return (bool) config('asr.security.admin_two_factor_required') && $user->isAdmin();
    }

    /**
     * A secret alone is not enough: the member must have confirmed it with a valid code.
     */
    public static function hasConfirmedTwoFactor(User $user): bool
    {
        return filled($user->two_factor_secret) && $user->two_factor_confirmed_at !== null;
    }
}
