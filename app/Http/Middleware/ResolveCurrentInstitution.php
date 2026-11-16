<?php

namespace App\Http\Middleware;

use App\Support\Institutions\CurrentInstitution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the institution view of the request from the signed-in user (and a national admin's switcher choice
 * in the session). Runs in the web group and in the panels' persistent auth middleware (so Livewire updates
 * re-resolve); API route groups add the `institution` alias after `auth:sanctum`.
 */
class ResolveCurrentInstitution
{
    public function handle(Request $request, Closure $next): Response
    {
        CurrentInstitution::instance()->resolveFor(
            $request->user(),
            $request->hasSession() ? $request->session() : null,
        );

        return $next($request);
    }
}
