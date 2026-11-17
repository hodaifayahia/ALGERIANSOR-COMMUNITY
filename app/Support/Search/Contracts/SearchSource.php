<?php

namespace App\Support\Search\Contracts;

use App\Enums\SearchType;
use App\Models\User;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One searchable type (Phase 9 contract §6.1, ADR P9-B): its query is exactly the set the module already shows the
 * viewer, matched through SearchTerm::apply() on whitelisted, qualified columns.
 */
interface SearchSource
{
    public function type(): SearchType;

    /**
     * Feature flag on, the panel offers the type, and the viewer may list it (ADR P9-C).
     */
    public function available(User $viewer, string $panelId): bool;

    /**
     * Visible, matching, eager-loaded records, newest first.
     *
     * @return Builder<covariant Model>
     */
    public function query(User $viewer, SearchTerm $term): Builder;

    /**
     * The hit of one record of query(), linking to the panel's existing page for it.
     */
    public function toHit(Model $record, string $panelId): SearchHit;
}
