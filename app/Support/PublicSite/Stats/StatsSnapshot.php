<?php

namespace App\Support\PublicSite\Stats;

use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

/**
 * Platform-wide public numbers at one moment (contract §6): metric values and chart series with their source
 * (`live`, `showcase` or `unavailable`). Immutable; CachedPublicStats caches it as toStorable() (scalars and arrays
 * only, because the cache stores refuse to unserialize objects: `cache.serializable_classes` is false).
 */
final readonly class StatsSnapshot
{
    public const string LIVE = 'live';

    public const string SHOWCASE = 'showcase';

    public const string UNAVAILABLE = 'unavailable';

    /**
     * @param  array<string, array{value: int|null, source: string}>  $metrics  keyed by PublicMetric value
     * @param  array<string, array{source: string, series: list<array{key: string, label: string, value: int}>}>  $charts  keyed by PublicChart value
     */
    public function __construct(
        public array $metrics,
        public array $charts,
        public CarbonImmutable $generatedAt,
    ) {}

    /**
     * A snapshot where every metric and chart is unavailable.
     */
    public static function unavailable(?CarbonImmutable $at = null): self
    {
        $metrics = [];

        foreach (PublicMetric::cases() as $metric) {
            $metrics[$metric->value] = ['value' => null, 'source' => self::UNAVAILABLE];
        }

        $charts = [];

        foreach (PublicChart::cases() as $chart) {
            $charts[$chart->value] = ['source' => self::UNAVAILABLE, 'series' => []];
        }

        return new self($metrics, $charts, $at ?? CarbonImmutable::now());
    }

    /**
     * Rebuilds a snapshot from toStorable(); null when the value does not have that shape (an empty cache, or an entry
     * written in another format).
     */
    public static function fromStorable(mixed $stored): ?self
    {
        if (! is_array($stored) || ! is_array($stored['metrics'] ?? null) || ! is_array($stored['charts'] ?? null) || ! is_string($stored['generated_at'] ?? null)) {
            return null;
        }

        try {
            $generatedAt = CarbonImmutable::parse($stored['generated_at']);
        } catch (InvalidFormatException) {
            return null;
        }

        return new self($stored['metrics'], $stored['charts'], $generatedAt);
    }

    /**
     * The snapshot as scalars and arrays only, for a cache store that unserializes without allowing PHP classes.
     *
     * @return array{metrics: array<string, array{value: int|null, source: string}>, charts: array<string, array{source: string, series: list<array{key: string, label: string, value: int}>}>, generated_at: string}
     */
    public function toStorable(): array
    {
        return [
            'metrics' => $this->metrics,
            'charts' => $this->charts,
            'generated_at' => $this->generatedAt->toIso8601String(),
        ];
    }

    public function metric(PublicMetric $metric): ?int
    {
        return $this->metrics[$metric->value]['value'] ?? null;
    }

    public function metricSource(PublicMetric $metric): string
    {
        return $this->metrics[$metric->value]['source'] ?? self::UNAVAILABLE;
    }

    /**
     * @return array{source: string, series: list<array{key: string, label: string, value: int}>}
     */
    public function chart(PublicChart $chart): array
    {
        return $this->charts[$chart->value] ?? ['source' => self::UNAVAILABLE, 'series' => []];
    }

    public function generatedAt(): CarbonImmutable
    {
        return $this->generatedAt;
    }

    /**
     * Shape of contract §6.3, with labels in the given locale.
     *
     * @return array{generated_at: string, metrics: array<string, array{value: int|null, source: string, label: string}>, charts: array<string, array{source: string, label: string, series: list<array{key: string, label: string, value: int}>}>}
     */
    public function toArray(string $locale): array
    {
        $metrics = [];

        foreach (PublicMetric::cases() as $metric) {
            $metrics[$metric->value] = [
                'value' => $this->metric($metric),
                'source' => $this->metricSource($metric),
                'label' => (string) __('enums.public_metric.'.$metric->value, [], $locale),
            ];
        }

        $charts = [];

        foreach (PublicChart::cases() as $chart) {
            $data = $this->chart($chart);
            $charts[$chart->value] = [
                'source' => $data['source'],
                'label' => (string) __('enums.public_chart.'.$chart->value, [], $locale),
                'series' => $data['series'],
            ];
        }

        return [
            'generated_at' => $this->generatedAt->toIso8601String(),
            'metrics' => $metrics,
            'charts' => $charts,
        ];
    }
}
