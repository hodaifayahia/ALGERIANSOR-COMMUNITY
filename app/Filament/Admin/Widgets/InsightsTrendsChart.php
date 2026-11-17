<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\Locale;
use App\Filament\Admin\Widgets\Support\ChartPalette;
use App\Models\User;
use App\Support\Insights\InstitutionInsights;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

/**
 * 12-month trends of the institution view (Phase 9 contract §8.2, ADR P9-D): posts, check-ins, approved volunteer
 * hours and new members. Access: `View:Insights`.
 */
class InsightsTrendsChart extends ChartWidget
{
    public const string PERMISSION = 'View:Insights';

    protected static ?int $sort = 5;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    protected int|string|array $columnSpan = 'full';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->checkPermissionTo(self::PERMISSION);
    }

    public function getHeading(): string
    {
        return __('insights.trends.heading');
    }

    public function getDescription(): string
    {
        return __('insights.trends.description');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $trends = app(InstitutionInsights::class)->trends();
        $colors = [
            'posts' => ChartPalette::students(),
            'check_ins' => ChartPalette::teachers(),
            'volunteer_hours' => ChartPalette::staff(),
            'new_members' => ChartPalette::alumni(),
        ];

        $datasets = [];

        foreach ($colors as $key => $color) {
            $datasets[] = [
                'label' => __("insights.trends.{$key}"),
                'data' => $trends['series'][$key] ?? [],
                'borderColor' => $color,
                'backgroundColor' => $color,
                'fill' => false,
                'tension' => 0.3,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $trends['labels'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return array_replace_recursive([
            'scales' => [
                'y' => ['beginAtZero' => true],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ], ChartPalette::directionOptions(app()->getLocale() === Locale::Ar->value));
    }

    public function getChartAssistiveContent(): View
    {
        return view('filament.admin.widgets.chart-table', [
            'caption' => $this->getHeading(),
            'firstColumn' => __('insights.trends.month'),
            'data' => $this->getCachedData(),
        ]);
    }
}
