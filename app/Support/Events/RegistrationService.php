<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\Events\EventRegistrationConfirmed;
use App\Notifications\Events\EventReminder;
use App\Notifications\Events\WaitlistPromoted;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Event registrations (Phases 5-6 contract §6, ADR P56-J). Registration is immediate while seats remain, else the
 * member joins the waiting list (when enabled), else it is refused. Cancelling frees the seat and promotes the oldest
 * waitlisted registration. Seat counts are read with the event row locked, so two members never take the last seat.
 * Check-in is done by the organiser (or an administrator with `Update:Event`) with the ticket code.
 */
final class RegistrationService
{
    /**
     * Registered while seats remain, else waitlisted (if enabled), else EventsException (full). A member who had
     * cancelled registers again with a new ticket and a new place in the queue.
     *
     * @throws AuthorizationException|EventsException
     */
    public function register(User $user, Event $event): EventRegistration
    {
        Gate::forUser($user)->authorize('register', $event);
        $this->throttle('registrations', 'registrations_per_hour', 3600, $user);

        $registration = DB::transaction(function () use ($user, $event): EventRegistration {
            $this->lock($event);

            $existing = EventRegistration::query()
                ->where('event_id', $event->getKey())
                ->where('user_id', $user->getKey())
                ->first();

            if ($existing?->isActive()) {
                throw EventsException::because('already_registered');
            }

            $existing?->delete();

            $status = match (true) {
                $this->seatsTaken($event) < ($event->capacity ?? PHP_INT_MAX) => RegistrationStatus::Registered,
                $event->waitlist_enabled => RegistrationStatus::Waitlisted,
                default => throw EventsException::because('full'),
            };

            return EventRegistration::query()->create([
                'event_id' => $event->getKey(),
                'user_id' => $user->getKey(),
                'status' => $status,
            ]);
        });

        $user->notify(new EventRegistrationConfirmed($registration));

        return $registration;
    }

    /**
     * Frees the seat and promotes the next waitlisted registration.
     *
     * @throws AuthorizationException
     */
    public function cancel(User $user, Event $event): void
    {
        Gate::forUser($user)->authorize('cancelRegistration', $event);

        $heldSeat = DB::transaction(function () use ($user, $event): bool {
            $this->lock($event);

            $registration = EventRegistration::query()
                ->where('event_id', $event->getKey())
                ->where('user_id', $user->getKey())
                ->active()
                ->firstOrFail();

            $heldSeat = $registration->status === RegistrationStatus::Registered;

            $registration->forceFill([
                'status' => RegistrationStatus::Cancelled,
                'cancelled_at' => now(),
                'checked_in_at' => null,
                'checked_in_by' => null,
            ])->save();

            return $heldSeat;
        });

        if ($heldSeat) {
            $this->promoteNext($event);
        }
    }

    /**
     * The organiser (or an administrator) removes a member's active registration before the event starts: it is
     * cancelled like the member's own cancellation, and the waiting list moves up.
     *
     * @throws AuthorizationException|EventsException
     */
    public function remove(User $actor, EventRegistration $registration): void
    {
        $event = Event::query()->find($registration->event_id);

        if ($event === null) {
            throw new AuthorizationException;
        }

        Gate::forUser($actor)->authorize('update', $event);

        if ($event->hasStarted() || ! $registration->isActive()) {
            throw EventsException::because('cannot_remove');
        }

        $heldSeat = $registration->status === RegistrationStatus::Registered;

        DB::transaction(fn (): bool => $registration->forceFill([
            'status' => RegistrationStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save());

        if ($heldSeat) {
            $this->promoteNext($event);
        }
    }

    /**
     * Promotes the oldest waitlisted registration (WaitlistPromoted), if the event is open and a seat is free.
     */
    public function promoteNext(Event $event): ?EventRegistration
    {
        $promoted = DB::transaction(function () use ($event): ?EventRegistration {
            $this->lock($event);

            if ($event->status !== EventStatus::Published || $event->hasStarted()
                || ($event->capacity !== null && $this->seatsTaken($event) >= $event->capacity)) {
                return null;
            }

            $next = EventRegistration::query()
                ->where('event_id', $event->getKey())
                ->waitlisted()
                ->orderBy('created_at')
                ->orderBy('id')
                ->first();

            $next?->forceFill(['status' => RegistrationStatus::Registered])->save();

            return $next;
        });

        if ($promoted !== null) {
            $promoted->user?->notify(new WaitlistPromoted($promoted));
        }

        return $promoted;
    }

    /**
     * Waitlisted, cancelled or another event's ticket → EventsException; a second check-in → EventsException
     * ("already").
     *
     * @throws AuthorizationException|EventsException
     */
    public function checkIn(User $organiser, Event $event, string $ticketCode): EventRegistration
    {
        Gate::forUser($organiser)->authorize('checkIn', $event);
        $this->throttle('check-ins', 'check_ins_per_minute', 60, $organiser);

        $code = trim($ticketCode);

        return DB::transaction(function () use ($organiser, $event, $code): EventRegistration {
            $registration = $code === '' ? null : EventRegistration::query()
                ->where('ticket_code', $code)
                ->lockForUpdate()
                ->first();

            if ($registration === null || $registration->event_id !== (int) $event->getKey()) {
                throw EventsException::because('unknown_ticket');
            }

            if ($registration->status === RegistrationStatus::Waitlisted) {
                throw EventsException::because('ticket_waitlisted');
            }

            if ($registration->status === RegistrationStatus::Cancelled) {
                throw EventsException::because('ticket_cancelled');
            }

            if ($registration->isCheckedIn()) {
                throw EventsException::because('already_checked_in', [
                    'time' => $registration->checked_in_at?->format('H:i') ?? '',
                ]);
            }

            $registration->forceFill([
                'checked_in_at' => now(),
                'checked_in_by' => $organiser->getKey(),
            ])->save();

            return $registration;
        });
    }

    /**
     * @throws AuthorizationException|EventsException
     */
    public function undoCheckIn(User $organiser, EventRegistration $registration): void
    {
        $event = Event::query()->find($registration->event_id);

        if ($event === null) {
            throw new AuthorizationException;
        }

        Gate::forUser($organiser)->authorize('checkIn', $event);

        if (! $registration->isCheckedIn()) {
            throw EventsException::because('not_checked_in');
        }

        DB::transaction(fn (): bool => $registration->forceFill(['checked_in_at' => null, 'checked_in_by' => null])->save());
    }

    /**
     * Reminds the registered members (not the waitlisted ones) of published events starting within
     * `asr.events.reminder_hours`, once per event: `reminder_sent_at` is claimed with a conditional update first, so
     * overlapping runs never remind twice. Run unrestricted (console). Returns the number of events reminded.
     */
    public function sendDueReminders(): int
    {
        $hours = max(1, (int) config('asr.events.reminder_hours', 24));
        $reminded = 0;

        Event::query()
            ->published()
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours($hours))
            ->orderBy('starts_at')
            ->each(function (Event $event) use (&$reminded): void {
                $claimed = Event::query()
                    ->whereKey($event->getKey())
                    ->whereNull('reminder_sent_at')
                    ->update(['reminder_sent_at' => now()]);

                if ($claimed === 0) {
                    return;
                }

                $recipients = EventRegistration::query()
                    ->where('event_id', $event->getKey())
                    ->registered()
                    ->with('user')
                    ->get()
                    ->map(fn (EventRegistration $registration): ?User => $registration->user)
                    ->filter();

                Notification::send($recipients, new EventReminder($event));
                $reminded++;
            });

        return $reminded;
    }

    /**
     * Seats held (registered rows) of the event.
     */
    private function seatsTaken(Event $event): int
    {
        return EventRegistration::query()->where('event_id', $event->getKey())->registered()->count();
    }

    /**
     * Locks the event row for the rest of the transaction (serialises the seat counting) and refreshes its state.
     */
    private function lock(Event $event): void
    {
        $fresh = Event::query()->whereKey($event->getKey())->lockForUpdate()->first();

        if ($fresh !== null) {
            $event->setRawAttributes($fresh->getAttributes(), true);
        }
    }

    /**
     * @throws EventsException
     */
    private function throttle(string $bucket, string $limitKey, int $decay, User $user): void
    {
        $key = 'events:'.$bucket.':'.$user->getKey();
        $limit = max(1, (int) config('asr.events.limits.'.$limitKey, 30));

        if (! RateLimiter::attempt($key, $limit, static fn (): bool => true, $decay)) {
            throw EventsException::because('rate_limited', ['seconds' => RateLimiter::availableIn($key)]);
        }
    }
}
