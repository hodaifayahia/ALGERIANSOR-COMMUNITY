<?php

namespace App\Http\Middleware;

use App\Enums\AccountStatus;
use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * First panel check, before Filament's Authenticate (bootstrap/app.php puts it ahead of
 * AuthenticatesRequests in the middleware priority list):
 *
 * - guests pass through: Authenticate sends them to `route('login')`;
 * - suspended, rejected and deleted accounts are signed out and sent to the login page with a message;
 *   the login page is shown in the language of that message (see signOut());
 * - unverified and pending accounts go to `homeUrl()` (verification notice / pending page);
 * - members of another panel go to their own panel.
 */
class EnsureUserCanAccessPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        $panel = Filament::getCurrentOrDefaultPanel();
        $guard = Filament::auth();
        $user = $guard->user();

        if (! $user instanceof User) {
            // The session still names an account the guard can no longer load (deleted account).
            if ($guard->id() !== null) {
                return $this->signOut($request, 'asr.access.unavailable');
            }

            return $next($request);
        }

        if ($user->trashed()) {
            return $this->signOut($request, 'asr.access.unavailable');
        }

        if (! $user->status->canSignIn()) {
            return $this->signOut($request, $user->status === AccountStatus::Rejected
                ? 'asr.access.rejected'
                : 'asr.access.suspended');
        }

        if (! $user->hasVerifiedEmail() || $user->isPending()) {
            return redirect()->to($user->homeUrl());
        }

        if ($user->canAccessPanel($panel)) {
            return $next($request);
        }

        $homePanelId = $user->homePanelId();

        // The member's own panel refuses them as well (e.g. a media-cell member whose role lost
        // Access:AdminPanel): redirecting would loop.
        abort_if($homePanelId === $panel->getId(), 403);

        if ($homePanelId !== null) {
            Notification::make()
                ->title(__('asr.access.wrong_panel'))
                ->warning()
                ->send();
        }

        return redirect()->to($user->homeUrl());
    }

    /**
     * Signs the member out and flashes the reason, translated in the request's language. Invalidating the
     * session also drops the visitor's language choice, and the login page is a guest page, so that language
     * is stored again in the new session (SetLocale::SESSION_KEY): the page and its message match.
     */
    protected function signOut(Request $request, string $messageKey): Response
    {
        $locale = app()->getLocale();
        $guard = Filament::auth();

        if ($guard instanceof StatefulGuard) {
            $guard->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(SetLocale::SESSION_KEY, $locale);
            Inertia::clearHistory();
        }

        return redirect()->route('login')->with('error', __($messageKey, [], $locale));
    }
}
