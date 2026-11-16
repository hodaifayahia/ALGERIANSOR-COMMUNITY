<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\Locale;
use App\Enums\MemberType;
use App\Filament\Admin\Widgets\Concerns\ShowsMemberStatistics;
use App\Filament\Admin\Widgets\Support\ChartPalette;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

/**
 * New accounts per month (all, then by member type) over the last 6, 12 or 24 months.
 */
class RegistrationsChart extends ChartWidget
{
    use ShowsMemberStatistics;

    /**
     * @var list<int>
     */
    public const array PERIODS = [6, 12, 24];

    protected static ?int $sort = 3;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '320px';

    public ?string $filter = '12';

    public function getHeading(): string
    {
        return __('admin.widgets.registrations.heading');
    }

    public function getDescription(): string
    {
        return __('admin.widgets.registrations.description');
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<int, string>
     */
    protected function getFilters(): array
    {
        $filters = [];

        foreach (self::PERIODS as $months) {
            $label = __('admin.widgets.registrations.period', ['months' => $months]);

            $filters[$months] = is_string($label) ? $label : (string) $months;
        }

        return $filters;
    }

    /**
     * The selected period; the filter comes from the browser, so anything else falls back to 12 months.
     */
    protected function selectedMonths(): int
    {
        $months = (int) $this->filter;

        return in_array($months, self::PERIODS, true) ? $months : 12;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $months = $this->selectedMonths();
        $statistics = new MemberStatistics;

        $line = fn (string $label, array $data, string $color, bool $fill = false): array => [
            'label' => $label,
            'data' => $data,
            'borderColor' => $color,
            'backgroundColor' => $fill ? $color.'33' : $color,
            'fill' => $fill,
            'tension' => 0.3,
        ];

        return [
            'datasets' => [
                $line(__('admin.widgets.registrations.total'), $statistics->registrations($months), ChartPalette::total(), fill: true),
                $line(MemberType::Student->getLabel(), $statistics->registrations($months, MemberType::Student), ChartPalette::students()),
                $line(MemberType::Teacher->getLabel(), $statistics->registrations($months, MemberType::Teacher), ChartPalette::teachers()),
                $line(MemberType::Staff->getLabel(), $statistics->registrations($months, MemberType::Staff), ChartPalette::staff()),
                $line(MemberType::Alumni->getLabel(), $statistics->registrations($months, MemberType::Alumni), ChartPalette::alumni()),
            ],
            'labels' => array_map(
                fn (string $month): string => CarbonImmutable::createFromFormat('!Y-m', $month)?->translatedFormat('M Y') ?? $month,
                $statistics->months($months),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return array_replace_recursive([
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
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
            'firstColumn' => __('admin.widgets.registrations.month'),
            'data' => $this->getCachedData(),
        ]);
    }
}
