<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

/**
 * Public identifier for URLs: an ordered UUID (v7) in the `uuid` column, used as the route key.
 * The bigint primary key stays internal.
 *
 * Models that also use Spatie's HasSlug must resolve the `resolveRouteBindingQuery` collision
 * (see Faculty and Department).
 */
trait HasPublicUuid
{
    use HasUuids;

    /**
     * The columns that receive a generated UUID on insert.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
