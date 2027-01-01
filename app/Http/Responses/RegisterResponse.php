<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToHomeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * After registration: the page the visitor wanted before signing up, else User::homeUrl() (the pending page for
 * accounts awaiting approval, the member's panel otherwise).
 */
class RegisterResponse implements RegisterResponseContract
{
    use RedirectsToHomeUrl;

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        return $this->redirectToIntendedHome($request);
    }
}
