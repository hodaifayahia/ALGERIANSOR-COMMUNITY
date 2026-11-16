<?php

namespace App\Http\Middleware;

use App\Support\Institutions\CurrentInstitution;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `institution.public` (contract D20): public pages are platform-wide whatever the visitor's auth state, so the rest
 * of the route pipeline (controller, Inertia shared and page props) runs unrestricted. A signed-in student browsing
 * the public site sees national figures, and cached public output never depends on who built it.
 */
class ServePublicPagesPlatformWide
{
    public function handle(Request $request, Closure $next): Response
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): Response => $next($request));
    }
}
