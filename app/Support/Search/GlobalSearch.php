<?php

namespace App\Support\Search;

use App\Enums\SearchType;
use App\Models\User;
use App\Support\Search\Contracts\SearchSource;
use App\Support\Search\Sources\PanelSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * The database search of the panels (Phase 9 contract §6.1, ADR P9-A/B/C): one source per type, each answering with
 * exactly the records its module already shows the viewer in that panel. Terms are never stored or logged.
 */
final class GlobalSearch
{
    /**
     * @return list<SearchType>
     */
    public function availableTypes(User $viewer, string $panelId): array
    {
        return array_values(array_filter(
            SearchType::cases(),
            fn (SearchType $type): bool => $this->source($type, $panelId)->available($viewer, $panelId),
        ));
    }

    public function isAvailable(User $viewer, string $panelId, SearchType $type): bool
    {
        return $this->source($type, $panelId)->available($viewer, $panelId);
    }

    /**
     * The first hits of every available type (`asr.search.preview_size`) and their totals, keyed by type value.
     *
     * @return array<string, array{total: int, hits: list<SearchHit>}>
     */
    public function preview(User $viewer, string $panelId, SearchTerm $term): array
    {
        $size = max(1, (int) config('asr.search.preview_size', 5));
        $preview = [];

        foreach ($this->availableTypes($viewer, $panelId) as $type) {
            $source = $this->source($type, $panelId);
            $query = $source->query($viewer, $term);
            $records = (clone $query)->limit($size)->get();

            if ($records->isEmpty()) {
                continue;
            }

            $preview[$type->value] = [
                'total' => $records->count() < $size ? $records->count() : $query->toBase()->getCountForPagination(),
                'hits' => $this->hits($source, $records->all(), $panelId),
            ];
        }

        return $preview;
    }

    /**
     * The first hits of one type, for the topbar search (no total).
     *
     * @return list<SearchHit>
     */
    public function top(User $viewer, string $panelId, SearchType $type, SearchTerm $term, int $limit): array
    {
        $source = $this->source($type, $panelId);

        if (! $source->available($viewer, $panelId)) {
            return [];
        }

        return $this->hits($source, $source->query($viewer, $term)->limit(max(1, $limit))->get()->all(), $panelId);
    }

    /**
     * @return LengthAwarePaginator<int, SearchHit>
     */
    public function paginate(User $viewer, string $panelId, SearchType $type, SearchTerm $term, int $page = 1): LengthAwarePaginator
    {
        $perPage = max(1, (int) config('asr.search.per_page', 20));
        $page = max(1, $page);
        $source = $this->source($type, $panelId);

        if (! $source->available($viewer, $panelId)) {
            return new LengthAwarePaginator([], 0, $perPage, $page);
        }

        $records = $source->query($viewer, $term)->paginate($perPage, ['*'], 'page', $page);

        return new LengthAwarePaginator(
            $this->hits($source, $records->items(), $panelId),
            $records->total(),
            $perPage,
            $records->currentPage(),
        );
    }

    private function source(SearchType $type, string $panelId): SearchSource
    {
        $source = $type->source();

        return $source instanceof PanelSource ? $source->forPanel($panelId) : $source;
    }

    /**
     * @param  array<array-key, Model>  $records
     * @return list<SearchHit>
     */
    private function hits(SearchSource $source, array $records, string $panelId): array
    {
        return array_values(array_map(fn (Model $record): SearchHit => $source->toHit($record, $panelId), $records));
    }
}
