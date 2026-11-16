<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToHomeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * After a successful sign-in (without two-factor challenge): the intended page, else User::homeUrl().
 */
class LoginResponse implements LoginResponseContract
{
    use RedirectsToHomeUrl;

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        return $this->redirectToIntendedHome($request);
    }
}
