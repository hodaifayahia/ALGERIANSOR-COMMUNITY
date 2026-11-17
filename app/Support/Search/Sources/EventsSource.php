<?php

namespace App\Support\Search\Sources;

use App\Enums\EventStatus;
use App\Enums\SearchType;
use App\Filament\Shared\Pages\Events\ViewEvent;
use App\Models\Event;
use App\Models\User;
use App\Support\Campus\CampusParticipation;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Events (Phase 9 contract §6.1), mirroring EventPolicy::view: participants see the events of their institution that
 * are published, that they organise, or that were cancelled after they registered; in `/admin`, administrators
 * holding ViewAny:Event see every event of the institution view. Hits open the ViewEvent page of the panel.
 */
final class EventsSource extends PanelSource
{
    public const array COLUMNS = ['events.title', 'events.description', 'events.location'];

    public function type(): SearchType
    {
        return SearchType::Events;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (self::isCampusPanel($panelId)) {
            return CampusParticipation::isParticipant($viewer, 'events');
        }

        return self::adminHolds($viewer, $panelId, 'ViewAny:Event') && $viewer->isAdministrator();
    }

    /**
     * @return Builder<Event>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = Event::query();

        if (! $this->inAdminPanel()) {
            $viewerId = (int) $viewer->getKey();

            $query->where('events.institution_id', $viewer->institution_id)
                ->where(fn (Builder $visible): Builder => $visible
                    ->where('events.status', EventStatus::Published->value)
                    ->orWhere('events.organizer_id', $viewerId)
                    ->orWhere(fn (Builder $cancelled): Builder => $cancelled
                        ->where('events.status', EventStatus::Cancelled->value)
                        ->whereHas('registrations', fn (Builder $registrations): Builder => $registrations->where('user_id', $viewerId))));
        }

        return self::newestFirst($term->apply($query, self::COLUMNS), 'starts_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Event) {
            throw new InvalidArgumentException('EventsSource expects an event.');
        }

        return new SearchHit(
            type: $this->type(),
            title: $record->title,
            excerpt: self::excerpt($record->description),
            url: ViewEvent::getUrl(['event' => $record], panel: $panelId),
            date: $record->starts_at,
        );
    }
}
