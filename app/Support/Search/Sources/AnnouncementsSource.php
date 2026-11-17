<?php

namespace App\Support\Search\Sources;

use App\Enums\SearchType;
use App\Filament\Shared\Pages\Announcements\Announcements;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Campus\CampusParticipation;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Announcements (Phase 9 contract §6.1): participants see AnnouncementTargeting::visibleTo (published, not expired,
 * national or of their institution, audience including them), opened in the Announcements page; in `/admin`, holders
 * of ViewAny:Announcement see what AnnouncementResource lists for the institution view.
 */
final class AnnouncementsSource extends PanelSource
{
    public const array COLUMNS = ['announcements.title', 'announcements.body'];

    public function __construct(private readonly AnnouncementTargeting $targeting) {}

    public function type(): SearchType
    {
        return SearchType::Announcements;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (self::isCampusPanel($panelId)) {
            return CampusParticipation::isParticipant($viewer, 'announcements');
        }

        return self::adminHolds($viewer, $panelId, 'ViewAny:Announcement') && $viewer->checkPermissionTo('View:Announcement');
    }

    /**
     * @return Builder<Announcement>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = $this->inAdminPanel() ? Announcement::query() : $this->targeting->visibleTo($viewer);

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Announcement) {
            throw new InvalidArgumentException('AnnouncementsSource expects an announcement.');
        }

        return new SearchHit(
            type: $this->type(),
            title: $record->title,
            excerpt: self::excerpt($record->body),
            url: $panelId === 'admin'
                ? AnnouncementResource::getUrl('view', ['record' => $record], panel: 'admin')
                : Announcements::getUrl(['a' => $record->uuid], panel: $panelId),
            date: $record->publish_at ?? $record->created_at,
        );
    }
}
