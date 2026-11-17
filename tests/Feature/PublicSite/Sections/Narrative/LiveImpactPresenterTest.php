<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Database\Seeders\PublicSiteSeeder;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * live_impact (contract §3.2, §3.4 rules 1–3 and 5, §6): live vs showcase vs empty, metric and chart hiding.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('is empty, with an empty state, while every metric is unavailable', function (): void {
    NarrativeSections::fakeStats();

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::LiveImpact));

    expect($payload->source->value)->toBe('empty')
        ->and($payload->data['metrics'])->toBe([])
        ->and($payload->data['join_href'])->toBe('/register');
});

it('presents live metrics with labels in the page locale and hides null and zero values', function (): void {
    NarrativeSections::fakeStats([
        'members' => ['value' => 320, 'source' => StatsSnapshot::LIVE],
        'partners' => ['value' => 0, 'source' => StatsSnapshot::LIVE],
        'beneficiaries' => ['value' => null, 'source' => StatsSnapshot::UNAVAILABLE],
    ]);

    $section = NarrativeSections::section(SectionType::LiveImpact);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('live')
        ->and($ar->data)->toHaveKeys(['metrics', 'charts', 'generated_at', 'report_href', 'join_href'])
        ->and($ar->data['metrics'])->toBe([['key' => 'members', 'value' => 320, 'label' => __('enums.public_metric.members', [], 'ar')]])
        ->and($fr->data['metrics'][0]['label'])->toBe(__('enums.public_metric.members', [], 'fr'))
        ->and($fr->data['report_href'])->toBe('/fr/impact');
});

it('badges the whole section as showcase when a shown number comes from the demo datasets', function (): void {
    NarrativeSections::fakeStats([
        'members' => ['value' => 320, 'source' => StatsSnapshot::LIVE],
        'verified_hours' => ['value' => 1500, 'source' => StatsSnapshot::SHOWCASE],
    ]);

    expect(NarrativeSections::present(NarrativeSections::section(SectionType::LiveImpact))->source->value)->toBe('showcase');
});

it('shows charts with at least two points only, as lines for time series', function (): void {
    NarrativeSections::fakeStats(charts: [
        'hours_per_month' => ['source' => StatsSnapshot::SHOWCASE, 'series' => [
            ['key' => '2026-10', 'label' => 'Oct', 'value' => 12],
            ['key' => '2026-11', 'label' => 'Nov', 'value' => 30],
        ]],
        'members_by_faculty' => ['source' => StatsSnapshot::LIVE, 'series' => [
            ['key' => 'fsecg', 'label' => 'FSECG', 'value' => 4],
        ]],
    ]);

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::LiveImpact, PublicPageKey::Impact), Locale::En);

    expect($payload->source->value)->toBe('showcase')
        ->and(collect($payload->data['charts'])->pluck('key')->all())->toBe(['hours_per_month'])
        ->and($payload->data['charts'][0]['kind'])->toBe('line')
        ->and($payload->data['report_href'])->toBeNull();
});

it('respects the metrics chosen in the options and the publication threshold', function (): void {
    config(['asr.public_site.min_public_metric' => 10]);
    NarrativeSections::fakeStats([
        'members' => ['value' => 9, 'source' => StatsSnapshot::LIVE],
        'students' => ['value' => 50, 'source' => StatsSnapshot::LIVE],
        'teachers' => ['value' => 12, 'source' => StatsSnapshot::LIVE],
    ]);

    $section = NarrativeSections::section(SectionType::LiveImpact);
    NarrativeSections::setOptions($section, ['metrics' => ['teachers', 'members', 'unknown']]);

    expect(collect(NarrativeSections::present($section)->data['metrics'])->pluck('key')->all())->toBe(['teachers']);
});
