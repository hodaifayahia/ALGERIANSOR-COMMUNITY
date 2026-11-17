<?php

namespace App\Support\PublicSite\Featured;

/**
 * Live items of one featured-content slot, registered by the module that owns them (contract §2.4).
 * Items are plain arrays already resolved in the requested locale, safe for a cached public payload.
 */
interface FeaturedContentProvider
{
    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $locale, int $limit): array;
}
