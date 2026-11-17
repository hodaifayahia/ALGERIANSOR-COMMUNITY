<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use App\Enums\PublicPageKey;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Stats\StatsSnapshot;

/**
 * Live impact (contract §3.2 `live_impact`, §6): the metrics and charts chosen in the options, from the cached
 * `PublicStats` snapshot. A metric whose value is null or below `asr.public_site.min_public_metric` is omitted, a
 * chart with fewer than two points too (§3.4 rule 5).
 *
 * Source: `showcase` as soon as one shown number comes from the demo datasets (the whole section is then badged, so
 * demo numbers are never presented as real), else `live`, else `empty` (honest empty state).
 */
final class LiveImpactPresenter implements SectionPresenter
{
    /**
     * Charts drawn as a line (time series); the others are bar charts.
     *
     * @var list<string>
     */
    private const array LINE_CHARTS = ['hours_per_month'];

    /**
     * @return SectionPayload `data`: array{metrics: list<array{key: string, value: int, label: string}>, charts: list<array{key: string, label: string, kind: 'bar'|'line', series: list<array{key: string, label: string, value: int}>}>, generated_at: string|null, report_href: string|null, join_href: string|null}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $snapshot = $context->stats();
        $array = $snapshot->toArray($context->locale->value);
        $sources = [];

        $metrics = [];
        $minimum = (int) config('asr.public_site.min_public_metric', 1);

        foreach ($this->keys($section->option('metrics'), PublicMetric::values()) as $key) {
            $metric = PublicMetric::tryFrom($key);
            $value = $metric !== null ? $snapshot->metric($metric) : null;

            if ($metric === null || $value === null || $value < $minimum || $snapshot->metricSource($metric) === StatsSnapshot::UNAVAILABLE) {
                continue;
            }

            $metrics[] = ['key' => $key, 'value' => $value, 'label' => $array['metrics'][$key]['label']];
            $sources[] = $snapshot->metricSource($metric);
        }

        $charts = [];

        foreach ($this->keys($section->option('charts'), PublicChart::values()) as $key) {
            $chart = PublicChart::tryFrom($key);

            if ($chart === null) {
                continue;
            }

            $data = $snapshot->chart($chart);
            $series = array_values(array_filter(
                $data['series'],
                static fn (array $point): bool => is_int($point['value']) && $point['value'] >= 0,
            ));

            if (count($series) < 2 || $data['source'] === StatsSnapshot::UNAVAILABLE) {
                continue;
            }

            $charts[] = [
                'key' => $key,
                'label' => $array['charts'][$key]['label'],
                'kind' => in_array($key, self::LINE_CHARTS, true) ? 'line' : 'bar',
                'series' => $series,
            ];
            $sources[] = $data['source'];
        }

        $links = [
            'report_href' => (bool) $section->option('show_report_link', false) && $context->page !== PublicPageKey::Impact
                ? $context->href('/impact')
                : null,
            'join_href' => $context->href('/register'),
        ];

        if ($metrics === [] && $charts === []) {
            return SectionPayload::empty(['metrics' => [], 'charts' => [], 'generated_at' => null, ...$links]);
        }

        $data = [
            'metrics' => $metrics,
            'charts' => $charts,
            'generated_at' => $snapshot->generatedAt()->toIso8601String(),
            ...$links,
        ];

        return in_array(StatsSnapshot::SHOWCASE, $sources, true) ? SectionPayload::showcase($data) : SectionPayload::live($data);
    }

    /**
     * The configured keys that exist (all known keys when the option is not a list).
     *
     * @param  list<string>  $known
     * @return list<string>
     */
    private function keys(mixed $configured, array $known): array
    {
        if (! is_array($configured)) {
            return $known;
        }

        return array_values(array_filter($configured, static fn (mixed $key): bool => is_string($key) && in_array($key, $known, true)));
    }
}
