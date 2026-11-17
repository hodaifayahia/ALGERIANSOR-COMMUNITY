<?php

use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\Reports;
use App\Filament\Admin\Widgets\InsightsOverview;
use App\Filament\Admin\Widgets\InsightsTrendsChart;
use App\Support\Institutions\CurrentInstitution;
use Livewire\Livewire;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\get;

/*
 * Insights widgets of the admin dashboard (Phase 9 contract §8.2): registered on the Dashboard, visible only with
 * `View:Insights` (administrators and institution administrators), numbers of the current institution view.
 */

beforeEach(function (): void {
    $this->world = QualityWorld::create();
});

it('registers both insights widgets on the admin dashboard', function (): void {
    expect((new Dashboard)->getWidgets())->toContain(InsightsOverview::class, InsightsTrendsChart::class);
});

it('shows the insights widgets only to members with View:Insights', function (string $member, bool $visible): void {
    QualityWorld::actingInPanel($this->world->everyone()[$member], 'admin');

    expect(InsightsOverview::canView())->toBe($visible)
        ->and(InsightsTrendsChart::canView())->toBe($visible);
})->with([
    'national admin' => ['national', true],
    'institution admin A' => ['admin.a', true],
    'media cell' => ['mediaCell', false],
    'teacher A' => ['teacher.a', false],
    'student A' => ['member.a', false],
    'partner' => ['partner', false],
]);

it('renders the KPIs of the institution view with links', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');
    app()->setLocale('ar');

    Livewire::test(InsightsOverview::class)
        ->assertOk()
        ->assertSee(__('insights.kpis.heading'))
        ->assertSee(__('insights.kpis.members'))
        ->assertSee(__('insights.kpis.certificates'))
        ->assertSee(__('insights.kpis.volunteer_hours'))
        ->assertSee(Reports::getUrl(), false);
});

it('renders the trends chart with four localised series', function (): void {
    QualityWorld::actingInPanel($this->world->national, 'admin');
    CurrentInstitution::instance()->viewAs($this->world->a->id);

    $component = Livewire::test(InsightsTrendsChart::class)->assertOk()->assertSee(__('insights.trends.heading'));

    $data = (fn (): array => $this->getCachedData())->call($component->instance());

    expect($data['datasets'])->toHaveCount(4)
        ->and(array_column($data['datasets'], 'label'))->toBe([
            __('insights.trends.posts'),
            __('insights.trends.check_ins'),
            __('insights.trends.volunteer_hours'),
            __('insights.trends.new_members'),
        ])
        ->and($data['labels'])->toHaveCount(12)
        ->and($data['datasets'][1]['data'][11])->toBe(1);
});

it('shows the insights on the dashboard of an institution administrator but not of the media cell', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');
    get(Dashboard::getUrl(panel: 'admin'))->assertOk()->assertSeeLivewire(InsightsOverview::class);

    QualityWorld::actingInPanel($this->world->mediaCell, 'admin');
    get(Dashboard::getUrl(panel: 'admin'))->assertOk()->assertDontSeeLivewire(InsightsOverview::class);
});
