<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Enums\EventFormat;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\Events\PublicEventsProvider;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public events page `/events` in the three locales (Phases 5-6 contract §8.4, ADR P56-K): the published public
 * upcoming events of the public institution (PublicEventsProvider), soonest first, up to `asr.events.public_limit`.
 * Visitors register after signing in, so the payload never depends on the viewer.
 */
class PublicEventController extends Controller
{
    public function index(PublicEventsProvider $provider): Response
    {
        $events = $provider->events((int) config('asr.events.public_limit', 24))
            ->map(fn (Event $event): array => [
                'uuid' => $event->uuid,
                'title' => $event->title,
                'summary' => $provider->summary($event),
                'type' => $event->type->getLabel(),
                'format' => $event->format->value,
                'format_label' => $event->format->getLabel(),
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at->toIso8601String(),
                'location' => $event->format === EventFormat::Online ? null : $event->location,
                'seats_left' => $event->seatsLeft(),
                'registration_open' => $event->registrationOpen() && ($event->seatsLeft() !== 0 || $event->waitlist_enabled),
            ])
            ->values()
            ->all();

        return Inertia::render('events/Index', [
            'events' => $events,
        ]);
    }
}
