<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\Locale;
use App\Enums\MemberType;
use App\Filament\Admin\Widgets\Concerns\ShowsMemberStatistics;
use App\Filament\Admin\Widgets\Support\ChartPalette;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;

/**
 * Active members per faculty, stacked by member type (horizontal bars: faculty names stay readable).
 */
class MembersByFacultyChart extends ChartWidget
{
    use ShowsMemberStatistics;

    protected static ?int $sort = 4;

    protected ?string $pollingInterval = null;

    protected ?string $maxHeight = '360px';

    public function getHeading(): string
    {
        return __('admin.widgets.members_by_faculty.heading');
    }

    public function getDescription(): string
    {
        return __('admin.widgets.members_by_faculty.description');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $rows = (new MemberStatistics)->membersByFaculty();

        if ($rows === []) {
            return [];
        }

        $dataset = fn (MemberType $type, string $color): array => [
            'label' => $type->getLabel(),
            'data' => array_map(fn (array $row): int => $row[$type->value], $rows),
            'backgroundColor' => $color,
            'borderColor' => $color,
            'borderRadius' => 4,
        ];

        return [
            'datasets' => [
                $dataset(MemberType::Student, ChartPalette::students()),
                $dataset(MemberType::Teacher, ChartPalette::teachers()),
                $dataset(MemberType::Staff, ChartPalette::staff()),
                $dataset(MemberType::Alumni, ChartPalette::alumni()),
            ],
            'labels' => array_map(
                fn (array $row): string => filled($row['faculty']->short_name) ? $row['faculty']->short_name : $row['faculty']->name,
                $rows,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return array_replace_recursive([
            'indexAxis' => 'y',
            'scales' => [
                'x' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
                'y' => ['stacked' => true],
            ],
            'plugins' => [
                'legend' => ['position' => 'bottom'],
            ],
        ], ChartPalette::directionOptions(app()->getLocale() === Locale::Ar->value, isHorizontalBar: true));
    }

    public function getChartAssistiveContent(): View
    {
        return view('filament.admin.widgets.chart-table', [
            'caption' => $this->getHeading(),
            'firstColumn' => __('models.attributes.faculty'),
            'data' => $this->getCachedData(),
        ]);
    }

    public function getEmptyStateHeading(): string
    {
        return __('admin.widgets.members_by_faculty.empty');
    }

    public function getEmptyStateIcon(): Heroicon
    {
        return Heroicon::OutlinedBuildingLibrary;
    }
}
