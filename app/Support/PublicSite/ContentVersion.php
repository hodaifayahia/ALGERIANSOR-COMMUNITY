<?php

namespace App\Support\PublicSite;

use Illuminate\Support\Facades\Cache;

/**
 * Version number of the public content, part of every public cache key (contract §2.4): bumping it makes the
 * cached page builds, the site chrome and the sitemap stale at once, without flushing the cache store.
 *
 * The version is seeded with the current timestamp, so an evicted key jumps forward and never reuses an old
 * version. bump() adds the key first because the `database` store's increment() returns false on a missing key.
 * bump() also drops the per-request memo of SiteImages, so a page built later in the same request sees the change.
 * Stateless: call it statically (`ContentVersion::bump()`) or through the container.
 */
final class ContentVersion
{
    public const string CACHE_KEY = 'asr.public_site.version';

    public static function current(): int
    {
        return (int) Cache::rememberForever(self::CACHE_KEY, fn (): int => (int) now()->timestamp);
    }

    public static function bump(): void
    {
        SiteImages::forget();

        if (Cache::add(self::CACHE_KEY, (int) now()->timestamp)) {
            return;
        }

        if (Cache::increment(self::CACHE_KEY) === false) {
            Cache::forever(self::CACHE_KEY, (int) now()->timestamp);
        }
    }
}
