<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * After `/logout`: Fortify's logout redirect (the home page), with the Inertia browser history cleared so Back cannot
 * show the signed-out member's pages (encrypted history, config/inertia.php). Fortify invalidates the session before
 * it builds this response, so the flag set here reaches the next Inertia page; a Logout event listener would run
 * before the invalidation and lose it.
 */
class LogoutResponse implements LogoutResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        Inertia::clearHistory();

        return redirect(Fortify::redirects('logout', '/'));
    }
}
