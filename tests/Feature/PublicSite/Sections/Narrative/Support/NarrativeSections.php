<?php

namespace Tests\Feature\PublicSite\Sections\Narrative\Support;

use App\Enums\Locale;
use App\Enums\PublicMetric;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionRegistry;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Carbon\CarbonImmutable;

/**
 * Helpers of the narrative section tests (T2): seeded sections, presenter runs and environment switches.
 * The tests seed Database\Seeders\PublicSiteSeeder first.
 */
final class NarrativeSections
{
    /**
     * The seeded section of a type on a page (home by default).
     */
    public static function section(SectionType $type, PublicPageKey $page = PublicPageKey::Home): PageSection
    {
        return PublicPage::for($page)->sections()->where('type', $type->value)->firstOrFail();
    }

    /**
     * The payload of the type's own presenter (resolved by convention through the registry).
     */
    public static function present(
        PageSection $section,
        Locale $locale = Locale::Ar,
        string $variant = 'a',
        bool $preview = false,
        ?PublicPageKey $page = null,
    ): ?SectionPayload {
        $context = new SectionContext($page ?? $section->page->key, $locale, $variant, $preview);

        return app(SectionRegistry::class)->presenterFor($section->type)->present($section->fresh() ?? $section, $context);
    }

    /**
     * Production-like placeholder behaviour: `[TO FILL` text is stripped (contract P3-E).
     */
    public static function stripPlaceholders(): void
    {
        config(['asr.public_site.placeholder_environments' => []]);
    }

    /**
     * Showcase datasets readable in the test environment (as in local/demo).
     */
    public static function enableShowcase(): void
    {
        config(['asr.public_site.showcase_environments' => ['testing']]);
    }

    /**
     * Replaces the public statistics with a fixed snapshot.
     *
     * @param  array<string, array{value: int|null, source: string}>  $metrics
     * @param  array<string, array{source: string, series: list<array{key: string, label: string, value: int}>}>  $charts
     */
    public static function fakeStats(array $metrics = [], array $charts = []): void
    {
        $base = StatsSnapshot::unavailable(CarbonImmutable::parse('2026-11-16 10:00:00'));
        $snapshot = new StatsSnapshot(array_replace($base->metrics, $metrics), array_replace($base->charts, $charts), $base->generatedAt);

        app()->instance(PublicStats::class, new class($snapshot) implements PublicStats
        {
            public function __construct(private StatsSnapshot $snapshot) {}

            public function snapshot(): StatsSnapshot
            {
                return $this->snapshot;
            }

            public function refresh(): StatsSnapshot
            {
                return $this->snapshot;
            }

            public function extend(PublicMetric $metric, string $provider): void {}
        });
    }

    /**
     * Writes content keys (dot paths) on a section.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setContent(PageSection $section, array $values): PageSection
    {
        $content = $section->content ?? [];

        foreach ($values as $path => $value) {
            data_set($content, $path, $value);
        }

        $section->forceFill(['content' => $content])->save();

        return $section;
    }

    /**
     * Writes options on a section.
     *
     * @param  array<string, mixed>  $values
     */
    public static function setOptions(PageSection $section, array $values): PageSection
    {
        $section->forceFill(['options' => array_replace($section->options ?? [], $values)])->save();

        return $section;
    }
}
