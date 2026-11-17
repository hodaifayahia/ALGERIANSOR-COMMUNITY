<?php

namespace App\Support\Calendar;

use App\Enums\CalendarEntryKind;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\VolunteerStatus;
use App\Models\Event;
use App\Models\InitiativeSession;
use App\Models\User;
use App\Support\Campus\CampusUrls;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * A member's calendar (Phases 5-6 contract §6): events they organise (not cancelled), events they registered for
 * (active registration, published) and sessions of the initiatives they volunteer in or supervise, sorted by start.
 * An entry is in the range when it overlaps [from, to). Everything stays in the member's institution.
 */
final class CalendarFeed
{
    public function __construct(private readonly CampusUrls $urls) {}

    /**
     * @return Collection<int, CalendarEntry>
     */
    public function entriesFor(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        if ($user->institution_id === null) {
            return new Collection;
        }

        return $this->organisedEvents($user, $from, $to)
            ->concat($this->registeredEvents($user, $from, $to))
            ->concat($this->sessions($user, $from, $to))
            ->sortBy(fn (CalendarEntry $entry): string => $entry->startsAt->format('YmdHis').$entry->title)
            ->values();
    }

    /**
     * @return Collection<int, CalendarEntry>
     */
    private function organisedEvents(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->events($user, $from, $to)
            ->where('organizer_id', $user->getKey())
            ->where('status', '!=', EventStatus::Cancelled->value)
            ->get()
            ->map(fn (Event $event): CalendarEntry => $this->eventEntry(CalendarEntryKind::OrganisedEvent, $event, $user));
    }

    /**
     * @return Collection<int, CalendarEntry>
     */
    private function registeredEvents(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->events($user, $from, $to)
            ->where('status', EventStatus::Published->value)
            ->where(fn (Builder $query) => $query->whereNull('organizer_id')->orWhere('organizer_id', '!=', $user->getKey()))
            ->whereHas('registrations', fn (Builder $query) => $query
                ->where('user_id', $user->getKey())
                ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value]))
            ->get()
            ->map(fn (Event $event): CalendarEntry => $this->eventEntry(CalendarEntryKind::RegisteredEvent, $event, $user));
    }

    /**
     * @return Collection<int, CalendarEntry>
     */
    private function sessions(User $user, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return InitiativeSession::query()
            ->with('initiative')
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->whereHas('initiative', fn (Builder $query) => $query
                ->withoutGlobalScopes()
                ->whereNull('deleted_at')
                ->where('institution_id', $user->institution_id)
                ->where(fn (Builder $query) => $query
                    ->where('supervisor_id', $user->getKey())
                    ->orWhereHas('volunteers', fn (Builder $query) => $query
                        ->where('user_id', $user->getKey())
                        ->where('status', VolunteerStatus::Active->value))))
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (InitiativeSession $session): bool => $session->initiative !== null)
            ->map(function (InitiativeSession $session) use ($user): CalendarEntry {
                $initiative = $session->initiative;
                assert($initiative !== null);

                return new CalendarEntry(
                    CalendarEntryKind::InitiativeSession,
                    filled($session->title) ? $initiative->title.' — '.$session->title : $initiative->title,
                    CarbonImmutable::instance($session->starts_at),
                    CarbonImmutable::instance($session->ends_at),
                    $session->location ?? $initiative->location,
                    $this->urls->initiative($initiative, $user),
                );
            })
            ->values();
    }

    /**
     * Events of the member's institution overlapping the range.
     *
     * @return Builder<Event>
     */
    private function events(User $user, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Event::withoutInstitutionScope()
            ->where('institution_id', $user->institution_id)
            ->where('starts_at', '<', $to)
            ->where('ends_at', '>', $from)
            ->orderBy('starts_at');
    }

    private function eventEntry(CalendarEntryKind $kind, Event $event, User $user): CalendarEntry
    {
        return new CalendarEntry(
            $kind,
            $event->title,
            CarbonImmutable::instance($event->starts_at),
            CarbonImmutable::instance($event->ends_at),
            $event->location ?? ($event->online_url !== null ? __('calendar.online') : null),
            $this->urls->event($event, $user),
        );
    }
}
