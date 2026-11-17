<?php

namespace Tests\Feature\Quality\Search\Support;

use App\Enums\SearchType;
use App\Models\Institution;
use App\Models\NewsPost;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Search\SearchTerm;
use App\Support\Search\Sources\PanelSource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Tests\Feature\Quality\Support\QualityWorld;

/**
 * Helpers of the Phase 9 search tests: sign a member in a panel (optionally viewing one institution) and read the
 * records a search source returns to them.
 */
final class SearchProbe
{
    public static function signIn(User $user, string $panelId, ?Institution $view = null): User
    {
        QualityWorld::actingInPanel($user, $panelId);

        if ($view !== null) {
            CurrentInstitution::instance()->viewAs((int) $view->getKey());
        }

        return $user;
    }

    /**
     * @return Collection<int, Model>
     */
    public static function records(User $viewer, string $panelId, SearchType $type, string $term = QualityWorld::TERM): Collection
    {
        $source = $type->source();
        $searchTerm = SearchTerm::from($term);

        if (! $source instanceof PanelSource || $searchTerm === null) {
            throw new LogicException('A panel source and a valid term are expected.');
        }

        return $source->forPanel($panelId)->query($viewer, $searchTerm)->get();
    }

    /**
     * Sorted ids of the records of a type, or null when the type is not available to the viewer in that panel.
     *
     * @return list<int>|null
     */
    public static function ids(User $viewer, string $panelId, SearchType $type, string $term = QualityWorld::TERM): ?array
    {
        if (! $type->source()->available($viewer, $panelId)) {
            return null;
        }

        return self::sorted(self::records($viewer, $panelId, $type, $term)->modelKeys());
    }

    /**
     * @param  array<int, Model|int>  $records
     * @return list<int>
     */
    public static function sorted(array $records): array
    {
        $ids = array_map(fn (Model|int $record): int => $record instanceof Model ? (int) $record->getKey() : $record, $records);
        sort($ids);

        return array_values($ids);
    }

    /**
     * Every record the viewer gets passes the policy `view` check (published news open on the public site instead:
     * NewsPostPolicy only guards the admin resource).
     */
    public static function everyRecordIsViewable(User $viewer, string $panelId, SearchType $type): bool
    {
        foreach (self::records($viewer, $panelId, $type) as $record) {
            $fresh = $record::query()->withoutGlobalScopes()->findOrFail($record->getKey());

            if ($fresh instanceof NewsPost && $panelId !== 'admin') {
                if ($fresh->published_at === null || $fresh->published_at->isFuture()) {
                    return false;
                }

                continue;
            }

            if (! Gate::forUser($viewer)->allows('view', $fresh)) {
                return false;
            }
        }

        return true;
    }
}
