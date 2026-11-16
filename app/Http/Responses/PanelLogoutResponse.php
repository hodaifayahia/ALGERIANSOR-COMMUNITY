<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Signing out from a Filament panel lands on the public home page, like Fortify's `/logout`. (Without a
 * Filament login page, Filament would redirect to the panel, which bounces guests to the login page.)
 * The Inertia browser history is cleared, as after `/logout` (LogoutResponse).
 */
class PanelLogoutResponse implements LogoutResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): RedirectResponse
    {
        Inertia::clearHistory();

        return redirect()->to(route('home'));
    }
}
