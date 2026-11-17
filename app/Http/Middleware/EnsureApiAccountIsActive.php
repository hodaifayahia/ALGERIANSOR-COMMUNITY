<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The panel access rule for the API (Phase 9 contract §8.3, ADR P9-G): a valid token of an account that is no longer
 * active (pending, suspended, rejected, deleted) or whose e-mail address is unverified answers 403 JSON. Runs after
 * `auth:sanctum`.
 */
class EnsureApiAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isActive() || ! $user->hasVerifiedEmail()) {
            return response()->json(['message' => __('api.inactive')], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
