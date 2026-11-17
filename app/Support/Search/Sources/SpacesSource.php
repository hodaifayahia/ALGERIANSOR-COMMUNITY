<?php

namespace App\Support\Search\Sources;

use App\Enums\SearchType;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Shared\Community\Pages\SpacePage;
use App\Models\Space;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Spaces (Phase 9 contract §6.1): participants see Space::visibleTo (open and request spaces they are not banned
 * from, invite-only ones they belong to); in `/admin`, holders of ViewAny:Space see every space of the institution
 * view, as SpaceResource does.
 */
final class SpacesSource extends PanelSource
{
    public const array COLUMNS = ['spaces.name', 'spaces.description'];

    public function type(): SearchType
    {
        return SearchType::Spaces;
    }

    protected function availableIn(User $viewer, string $panelId): bool
    {
        if (self::isCampusPanel($panelId)) {
            return app(CommunityAccess::class)->canParticipate($viewer);
        }

        return self::adminHolds($viewer, $panelId, 'ViewAny:Space') && $viewer->checkPermissionTo('Update:Space');
    }

    /**
     * @return Builder<Space>
     */
    public function query(User $viewer, SearchTerm $term): Builder
    {
        $query = Space::query()->select(['spaces.id', 'spaces.uuid', 'spaces.name', 'spaces.description', 'spaces.created_at']);

        if (! $this->inAdminPanel()) {
            $query->visibleTo($viewer);
        }

        return self::newestFirst($term->apply($query, self::COLUMNS), 'created_at');
    }

    public function toHit(Model $record, string $panelId): SearchHit
    {
        if (! $record instanceof Space) {
            throw new InvalidArgumentException('SpacesSource expects a space.');
        }

        return new SearchHit(
            type: $this->type(),
            title: $record->name,
            excerpt: self::excerpt($record->description),
            url: $panelId === 'admin'
                ? SpaceResource::getUrl('edit', ['record' => $record], panel: 'admin')
                : SpacePage::getUrl(['space' => $record], panel: $panelId),
            date: $record->created_at,
        );
    }
}
