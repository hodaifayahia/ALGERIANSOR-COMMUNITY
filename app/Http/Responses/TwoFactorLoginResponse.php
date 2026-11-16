<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToHomeUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * After a successful two-factor challenge (code or recovery code): the intended page, else User::homeUrl().
 */
class TwoFactorLoginResponse implements TwoFactorLoginResponseContract
{
    use RedirectsToHomeUrl;

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return $this->redirectToIntendedHome($request);
    }
}
