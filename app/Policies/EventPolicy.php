<?php

namespace App\Policies;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use App\Policies\Concerns\ChecksInstitution;
use App\Support\Campus\CampusParticipation;

/**
 * Events (Phases 5-6 contract §5.3, ADR P56-J). Administrators act through the `activities` permissions on their
 * institution; teachers organise their own events; participants (teachers and students) see the published events of
 * their institution, register and cancel. Registrants keep seeing an event that was cancelled.
 */
class EventPolicy
{
    use ChecksInstitution;

    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('ViewAny:Event') || CampusParticipation::isParticipant($user, 'events');
    }

    public function view(User $user, Event $event): bool
    {
        if (! $this->sameInstitution($user, $event)) {
            return false;
        }

        if ($user->checkPermissionTo('View:Event') || $this->isOrganiser($user, $event)) {
            return true;
        }

        if (! CampusParticipation::isParticipant($user, 'events')) {
            return false;
        }

        return $event->status === EventStatus::Published
            || ($event->status === EventStatus::Cancelled && $event->registrations()->where('user_id', $user->getKey())->exists());
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Create:Event') || CampusParticipation::isTeacherParticipant($user, 'events');
    }

    public function update(User $user, Event $event): bool
    {
        return $this->sameInstitution($user, $event)
            && ($user->checkPermissionTo('Update:Event') || $this->isOrganiser($user, $event));
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->sameInstitution($user, $event)
            && ($user->checkPermissionTo('Delete:Event') || $this->isOrganiser($user, $event));
    }

    public function restore(User $user, Event $event): bool
    {
        return $this->sameInstitution($user, $event) && $user->checkPermissionTo('Restore:Event');
    }

    public function forceDelete(User $user, Event $event): bool
    {
        return $this->sameInstitution($user, $event) && $user->checkPermissionTo('ForceDelete:Event');
    }

    public function deleteAny(User $user): bool
    {
        return $user->checkPermissionTo('DeleteAny:Event');
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /**
     * Participants of the event's institution, while registration is open, except its organiser.
     */
    public function register(User $user, Event $event): bool
    {
        return CampusParticipation::isParticipant($user, 'events')
            && $this->sameInstitution($user, $event)
            && $event->registrationOpen()
            && ! $event->isOrganisedBy($user);
    }

    /**
     * The member's own active registration, before the event starts.
     */
    public function cancelRegistration(User $user, Event $event): bool
    {
        return ! $event->hasStarted()
            && $event->registrations()
                ->where('user_id', $user->getKey())
                ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value])
                ->exists();
    }

    public function checkIn(User $user, Event $event): bool
    {
        return $event->status === EventStatus::Published && $this->update($user, $event);
    }

    public function exportAttendance(User $user, Event $event): bool
    {
        return $this->update($user, $event);
    }

    /**
     * The organiser, while still an active member (teachers: while participating).
     */
    private function isOrganiser(User $user, Event $event): bool
    {
        return $event->isOrganisedBy($user)
            && ($user->isAdministrator() ? $user->isActive() : CampusParticipation::isParticipant($user, 'events'));
    }
}
