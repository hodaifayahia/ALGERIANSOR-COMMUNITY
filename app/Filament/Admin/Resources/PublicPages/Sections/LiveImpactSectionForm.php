<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\PublicChart;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;

/**
 * Admin form of live impact (contract §3.2 `live_impact`): which metrics and charts are shown, and the link to the
 * impact page. The numbers come from the platform (PublicStats); nothing is typed here.
 */
class LiveImpactSectionForm extends SectionForm
{
    public static function components(): array
    {
        $charts = [];

        foreach (PublicChart::cases() as $chart) {
            $charts[$chart->value] = (string) $chart->getLabel();
        }

        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::metrics('options.metrics')
                ->helperText(__('sections.live_impact.metrics_help')),
            CheckboxList::make('options.charts')
                ->label(__('sections.live_impact.charts'))
                ->options($charts)
                ->in(array_keys($charts)),
            Toggle::make('options.show_report_link')
                ->label(__('sections.live_impact.show_report_link')),
        ];
    }
}
