<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Enums\EventFormat;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Institution;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Featured\FeaturedContentProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Public events (ADR P56-K): the published public upcoming events of the public (primary) institution, soonest
 * first. Feeds the public `featured_now.events` slot in the shape documented on FeaturedNowPresenter::present() and
 * the `/events` page (PublicEventController). Never depends on the viewer, so public output stays cacheable.
 */
final class PublicEventsProvider implements FeaturedContentProvider
{
    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $locale, int $limit): array
    {
        // Unprefixed path: FeaturedNowPresenter localises it with SectionContext::href().
        $url = route('events.index', absolute: false);

        return $this->events($limit)->map(fn (Event $event): array => [
            'key' => $event->uuid,
            'title' => $event->title,
            'summary' => $this->summary($event),
            'date' => $event->starts_at->toIso8601String(),
            'venue_type' => $event->format === EventFormat::Online ? 'online' : 'on_site',
            'venue' => $event->location,
            'spots_left' => $event->seatsLeft(),
            'image' => null,
            'url' => $url,
        ])->values()->all();
    }

    /**
     * @return Collection<int, Event>
     */
    public function events(int $limit): Collection
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): Collection => Event::query()
            ->where('institution_id', Institution::primaryId())
            ->published()
            ->public()
            ->upcoming()
            ->withCount(['registrations as registered_count' => fn (Builder $query): Builder => $query->where('status', RegistrationStatus::Registered->value)])
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get());
    }

    public function summary(Event $event): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $event->description), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return $text === '' ? null : Str::limit($text, 180);
    }
}
