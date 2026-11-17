<?php

namespace App\Support\PublicSite\Stats\Providers;

use App\Enums\PublicMetric;
use App\Support\PublicSite\Stats\MetricProvider;

/**
 * Metric providers registered by later modules (PublicStats::extend(), e.g. Phase 7 registers verified hours).
 *
 * Registrations happen once, at boot, so the registry lives as a container singleton (registered on first use) rather
 * than on the request-scoped CachedPublicStats instance: under Octane a scoped instance is rebuilt for each request
 * and would lose what the providers registered at boot.
 */
final class MetricProviderRegistry
{
    /**
     * @var array<string, class-string<MetricProvider>>
     */
    private array $providers = [];

    public static function instance(): self
    {
        app()->singletonIf(self::class);

        return app(self::class);
    }

    /**
     * @param  class-string<MetricProvider>  $provider
     */
    public function register(PublicMetric $metric, string $provider): void
    {
        $this->providers[$metric->value] = $provider;
    }

    public function has(PublicMetric $metric): bool
    {
        return isset($this->providers[$metric->value]);
    }

    /**
     * The provider's live value, or null when no provider is registered (or it has no value).
     */
    public function value(PublicMetric $metric): ?int
    {
        $provider = $this->providers[$metric->value] ?? null;

        if ($provider === null) {
            return null;
        }

        $value = app($provider)->value();

        return $value === null ? null : max(0, $value);
    }
}
