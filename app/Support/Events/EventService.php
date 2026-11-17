<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\Events\EventCancelled;
use App\Support\Community\ContentSanitizer;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Events (Phases 5-6 contract §6, ADR P56-J): writes, publication and cancellation. Every write authorises the actor
 * through EventPolicy and runs in a transaction; descriptions are sanitised (ContentSanitizer) and the schedule rules
 * (ends after starts, deadline not after the start, place or link required by the format) are checked here too, so
 * no caller can bypass them. A new event is a draft organised by its creator.
 */
final class EventService
{
    /**
     * Attributes a caller may write.
     *
     * @var list<string>
     */
    public const array ATTRIBUTES = [
        'title', 'description', 'type', 'format', 'location', 'online_url', 'starts_at', 'ends_at',
        'registration_deadline', 'capacity', 'waitlist_enabled', 'is_public',
    ];

    public function __construct(
        private readonly ContentSanitizer $sanitizer,
        private readonly RegistrationService $registrations,
    ) {}

    /**
     * @param  array<string, mixed>  $data  self::ATTRIBUTES, plus `institution_id` (national administrators only)
     *
     * @throws AuthorizationException|ValidationException
     */
    public function create(User $organiser, array $data): Event
    {
        Gate::forUser($organiser)->authorize('create', Event::class);

        $institutionId = $organiser->canAccessAllInstitutions() && filled($data['institution_id'] ?? null)
            ? (int) $data['institution_id']
            : $organiser->institution_id;

        if ($institutionId === null) {
            throw ValidationException::withMessages(['institution_id' => __('events.errors.institution_required')]);
        }

        $attributes = $this->clean($data);

        return DB::transaction(fn (): Event => Event::query()->create([
            ...$attributes,
            'institution_id' => $institutionId,
            'organizer_id' => $organiser->getKey(),
            'status' => EventStatus::Draft,
        ]));
    }

    /**
     * Updates the event; a larger capacity promotes waitlisted members at once.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException|ValidationException|EventsException
     */
    public function update(User $actor, Event $event, array $data): Event
    {
        Gate::forUser($actor)->authorize('update', $event);

        if ($event->status === EventStatus::Cancelled) {
            throw EventsException::because('cancelled');
        }

        $attributes = $this->clean([...Arr::only($event->attributesToArray(), self::ATTRIBUTES), ...$data]);

        DB::transaction(fn (): bool => $event->fill($attributes)->save());

        while ($this->registrations->promoteNext($event) instanceof EventRegistration) {
            // Fills every seat the new capacity freed.
        }

        return $event;
    }

    /**
     * @throws AuthorizationException|EventsException
     */
    public function publish(User $actor, Event $event): void
    {
        Gate::forUser($actor)->authorize('update', $event);

        if ($event->status !== EventStatus::Draft) {
            throw EventsException::because('not_draft');
        }

        if ($event->hasStarted()) {
            throw EventsException::because('already_started');
        }

        DB::transaction(fn (): bool => $event->forceFill(['status' => EventStatus::Published])->save());
    }

    /**
     * Cancels the event and notifies its active registrants (their registrations stay, so they keep seeing it).
     *
     * @throws AuthorizationException|EventsException
     */
    public function cancel(User $actor, Event $event): void
    {
        Gate::forUser($actor)->authorize('update', $event);

        if ($event->status === EventStatus::Cancelled) {
            throw EventsException::because('cancelled');
        }

        if ($event->hasEnded()) {
            throw EventsException::because('already_ended');
        }

        $wasPublished = $event->status === EventStatus::Published;

        DB::transaction(fn (): bool => $event->forceFill(['status' => EventStatus::Cancelled])->save());

        if (! $wasPublished) {
            return;
        }

        $recipients = EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->active()
            ->with('user')
            ->get()
            ->map(fn (EventRegistration $registration): ?User => $registration->user)
            ->filter();

        Notification::send($recipients, new EventCancelled($event, $actor));
    }

    /**
     * @throws AuthorizationException
     */
    public function delete(User $actor, Event $event): void
    {
        Gate::forUser($actor)->authorize('delete', $event);

        DB::transaction(fn (): ?bool => $event->delete());
    }

    /**
     * The writable attributes, typed, sanitised and checked against the schedule and format rules.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function clean(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $format = $this->enum(EventFormat::class, $data['format'] ?? null) ?? EventFormat::OnSite;
        $startsAt = $this->date($data['starts_at'] ?? null);
        $endsAt = $this->date($data['ends_at'] ?? null);
        $deadline = $this->date($data['registration_deadline'] ?? null);
        $location = $this->text($data['location'] ?? null);
        $link = $this->text($data['online_url'] ?? null);
        $capacity = filled($data['capacity'] ?? null) ? max(1, (int) $data['capacity']) : null;
        $errors = [];

        if ($title === '' || mb_strlen($title) > (int) config('asr.events.title_max', 160)) {
            $errors['title'] = __('events.errors.title_invalid');
        }

        if ($startsAt === null) {
            $errors['starts_at'] = __('events.errors.starts_required');
        }

        if ($endsAt === null || ($startsAt !== null && $endsAt->lte($startsAt))) {
            $errors['ends_at'] = __('events.errors.ends_after_starts');
        }

        if ($deadline !== null && $startsAt !== null && $deadline->gt($startsAt)) {
            $errors['registration_deadline'] = __('events.errors.deadline_before_start');
        }

        if ($format->needsLocation() && $location === null) {
            $errors['location'] = __('events.errors.location_required');
        }

        if ($format->needsLink() && ($link === null || ! filter_var($link, FILTER_VALIDATE_URL) || ! preg_match('#^https?://#i', $link))) {
            $errors['online_url'] = __('events.errors.link_required');
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $description = $this->text($data['description'] ?? null);

        return [
            'title' => $title,
            'description' => $description === null ? null : $this->sanitizer->sanitize($description),
            'type' => $this->enum(EventType::class, $data['type'] ?? null) ?? EventType::Other,
            'format' => $format,
            'location' => $format->needsLocation() ? $location : null,
            'online_url' => $format->needsLink() ? $link : null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'registration_deadline' => $deadline,
            'capacity' => $capacity,
            'waitlist_enabled' => (bool) ($data['waitlist_enabled'] ?? true),
            'is_public' => (bool) ($data['is_public'] ?? false),
        ];
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum|null
     */
    private function enum(string $enum, mixed $value): ?BackedEnum
    {
        if ($value instanceof $enum) {
            return $value;
        }

        return is_string($value) ? $enum::tryFrom($value) : null;
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
