<?php

namespace App\Policies;

use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Event registrations: the member's own, and every registration of an event the user may check in. Written by
 * RegistrationService only.
 */
class EventRegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, EventRegistration $registration): bool
    {
        if ($registration->user_id === (int) $user->getKey()) {
            return true;
        }

        $event = $registration->event;

        return $event !== null && Gate::forUser($user)->allows('checkIn', $event);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, EventRegistration $registration): bool
    {
        return false;
    }

    public function delete(User $user, EventRegistration $registration): bool
    {
        return false;
    }
}
