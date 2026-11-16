<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Settings\GeneralSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * `/account/pending` (`account.pending`): where verified accounts awaiting approval (teachers, and staff when
 * their approval is required) land. Everyone else is sent to their own home (User::homeUrl()).
 *
 * Created by Core; owned by B2 (resources/js/pages/account/Pending.vue renders it).
 */
class PendingAccountController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isPending() || ! $user->hasVerifiedEmail()) {
            return redirect()->to($user->homeUrl());
        }

        $memberType = $user->loadMissing('profile')->profile?->member_type;
        $supportEmail = GeneralSettings::valueOrDefault('contact_email');

        return Inertia::render('account/Pending', [
            'account' => [
                'status' => $user->status->value,
                'status_label' => $user->status->getLabel(),
                'member_type' => $memberType?->value,
                'member_type_label' => $memberType?->getLabel(),
                'submitted_at' => $user->created_at?->toIso8601String(),
                'email' => $user->email,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
            'supportEmail' => is_string($supportEmail) && $supportEmail !== '' ? $supportEmail : null,
        ]);
    }
}
