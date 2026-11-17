<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VolunteerHour;
use Illuminate\Support\Facades\Gate;

/**
 * Volunteer hours (ADR P56-L): the volunteer sees and edits their pending hours; whoever reviews the initiative's hours
 * approves or rejects pending hours of others. Approved hours are final.
 */
class VolunteerHourPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, VolunteerHour $hour): bool
    {
        return $this->isOwner($user, $hour) || $this->canReview($user, $hour);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, VolunteerHour $hour): bool
    {
        return $this->isOwner($user, $hour) && $hour->isPending();
    }

    public function delete(User $user, VolunteerHour $hour): bool
    {
        return $this->isOwner($user, $hour) && $hour->isPending();
    }

    public function review(User $user, VolunteerHour $hour): bool
    {
        return $hour->isPending() && ! $this->isOwner($user, $hour) && $this->canReview($user, $hour);
    }

    private function isOwner(User $user, VolunteerHour $hour): bool
    {
        return $hour->user_id === (int) $user->getKey();
    }

    private function canReview(User $user, VolunteerHour $hour): bool
    {
        $initiative = $hour->initiative;

        return $initiative !== null && Gate::forUser($user)->allows('reviewHours', $initiative);
    }
}
