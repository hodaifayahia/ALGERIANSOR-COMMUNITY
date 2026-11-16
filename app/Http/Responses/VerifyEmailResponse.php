<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToHomeUrl;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * After the verification link was opened: the intended page, else User::homeUrl() (the pending page for accounts
 * awaiting approval, the member's panel otherwise), with a confirmation message where the member lands.
 */
class VerifyEmailResponse implements VerifyEmailResponseContract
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

        $user = $request->user();

        if ($user instanceof User && $user->hasVerifiedEmail()) {
            $this->flashVerifiedMessage($request, $user);
        }

        return $this->redirectToIntendedHome($request);
    }

    /**
     * Accounts awaiting approval land on the Inertia pending page (shared `flash.success`); everyone else lands
     * in a Filament panel, which shows Filament notifications.
     */
    protected function flashVerifiedMessage(Request $request, User $user): void
    {
        $message = __('account.verify.verified');

        if ($user->isPending()) {
            $request->session()->flash('success', $message);

            return;
        }

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }
}
