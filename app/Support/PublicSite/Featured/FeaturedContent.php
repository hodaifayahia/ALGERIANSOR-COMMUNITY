<?php

namespace App\Support\PublicSite\Featured;

/**
 * Registry of featured-content providers (contract §2.4, §0.2 named deferrals): later modules register a provider
 * per slot from a service provider's boot(); presenters ask the registry first (live data) and fall back to the
 * showcase datasets. Phase 3 registers none.
 *
 * Bound as a singleton: registrations happen once at boot and never change afterwards (Octane-safe).
 */
final class FeaturedContent
{
    public const string EVENTS = 'featured_now.events';

    public const string OPPORTUNITIES = 'featured_now.opportunities';

    public const string STORY = 'featured_now.story';

    public const string NEWS = 'news_social.news';

    public const string REFLECTIONS = 'testimonials.reflections';

    /**
     * @var array<string, class-string<FeaturedContentProvider>>
     */
    private array $providers = [];

    /**
     * @param  class-string<FeaturedContentProvider>  $provider
     */
    public function extend(string $slot, string $provider): void
    {
        $this->providers[$slot] = $provider;
    }

    public function has(string $slot): bool
    {
        return isset($this->providers[$slot]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $slot, string $locale, int $limit): array
    {
        $provider = $this->providers[$slot] ?? null;

        if ($provider === null || $limit < 1) {
            return [];
        }

        /** @var FeaturedContentProvider $instance */
        $instance = app($provider);

        return array_slice(array_values($instance->items($locale, $limit)), 0, $limit);
    }
}
