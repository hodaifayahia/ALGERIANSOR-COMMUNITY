<?php

namespace App\Filament\Support;

use App\Models\User;
use App\Support\Search\GlobalSearch;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Filament\Facades\Filament;
use Filament\GlobalSearch\GlobalSearchResult;
use Filament\GlobalSearch\GlobalSearchResults;
use Filament\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Filament\GlobalSearch\Providers\DefaultGlobalSearchProvider;

/**
 * Topbar search of every ASR panel (Phase 9 contract §6.1): Filament's resource results plus one category per
 * available search type, with at most `asr.search.topbar_limit` hits each. Nothing runs for a term outside the
 * SearchTerm bounds.
 */
class AsrGlobalSearchProvider implements GlobalSearchProvider
{
    public function getResults(string $query): ?GlobalSearchResults
    {
        $term = SearchTerm::from($query);

        if ($term === null) {
            return null;
        }

        $results = (new DefaultGlobalSearchProvider)->getResults($term->value()) ?? GlobalSearchResults::make();
        $user = Filament::auth()->user();
        $panelId = Filament::getCurrentPanel()?->getId();

        if (! $user instanceof User || $panelId === null) {
            return $results;
        }

        $search = app(GlobalSearch::class);
        $limit = max(1, (int) config('asr.search.topbar_limit', 3));

        foreach ($search->availableTypes($user, $panelId) as $type) {
            $hits = $search->top($user, $panelId, $type, $term, $limit);

            if ($hits === []) {
                continue;
            }

            $results->category((string) $type->getLabel(), array_map(
                fn (SearchHit $hit): GlobalSearchResult => new GlobalSearchResult(
                    title: $hit->title,
                    url: $hit->url,
                    details: [__('search.type') => (string) $type->getLabel()],
                ),
                $hits,
            ));
        }

        return $results;
    }
}
