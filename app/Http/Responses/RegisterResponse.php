<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToHomeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * After registration: User::homeUrl(), i.e. the e-mail verification notice for every new account.
 * A page the visitor wanted before signing up stays the intended URL, so it is opened after verification.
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

        return $this->redirectToHome($request);
    }
}
