<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;

/**
 * Law 18-07 (ADR P56-M): erases a member's event registrations (a seat they held is offered to the waiting list) and
 * detaches them from the events they organised and the check-ins they recorded, which stay; exports their
 * registrations. Called unrestricted by PurgeDeletedAccount and ExportPersonalData.
 */
final class EventEraser
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function eraseMember(User $user): void
    {
        $registrations = EventRegistration::query()->where('user_id', $user->getKey())->get();
        $eventIds = $registrations->filter(fn (EventRegistration $registration): bool => $registration->isActive())
            ->pluck('event_id')
            ->all();

        EventRegistration::query()->where('user_id', $user->getKey())->delete();
        EventRegistration::query()->where('checked_in_by', $user->getKey())->update(['checked_in_by' => null]);
        Event::withoutGlobalScopes()->withTrashed()->where('organizer_id', $user->getKey())->update(['organizer_id' => null]);

        Event::withoutGlobalScopes()->whereIn('id', $eventIds)->get()->each(function (Event $event): void {
            $this->registrations->promoteNext($event);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function exportMember(User $user): array
    {
        return [
            'registrations' => EventRegistration::query()
                ->where('user_id', $user->getKey())
                ->with(['event' => fn ($query) => $query->withoutGlobalScopes()->withTrashed()])
                ->orderBy('id')
                ->get()
                ->map(fn (EventRegistration $registration): array => [
                    'event' => $registration->event?->title,
                    'starts_at' => $registration->event?->starts_at->toIso8601String(),
                    'status' => $registration->status->value,
                    'registered_at' => $registration->created_at?->toIso8601String(),
                    'checked_in_at' => $registration->checked_in_at?->toIso8601String(),
                ])
                ->all(),
        ];
    }
}
