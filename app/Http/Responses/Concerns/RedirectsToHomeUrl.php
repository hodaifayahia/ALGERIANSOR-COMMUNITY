<?php

namespace App\Http\Responses\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends a member to their own home (User::homeUrl()): the verification notice, the pending page or the panel of
 * their role. Inertia visits that end on a panel get a full page visit (HandleInertiaRequests turns the redirect
 * into an Inertia location response), because the panels are not Inertia pages.
 */
trait RedirectsToHomeUrl
{
    /**
     * Back to the page the member wanted before signing in, if any, else their home.
     */
    protected function redirectToIntendedHome(Request $request): RedirectResponse
    {
        return redirect()->intended($this->homeUrl($request));
    }

    protected function redirectToHome(Request $request): RedirectResponse
    {
        return redirect()->to($this->homeUrl($request));
    }

    protected function homeUrl(Request $request): string
    {
        $user = $request->user();

        return $user instanceof User ? $user->homeUrl() : url('/');
    }
}
