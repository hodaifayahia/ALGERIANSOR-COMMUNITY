<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Admin form of "Right now" (contract §3.2 `featured_now`): which blocks are shown and how many items each holds.
 * The items come from the modules (or the demo datasets in local/demo environments).
 */
class FeaturedNowSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            Toggle::make('options.show_events')
                ->label(__('sections.featured_now.show_events'))
                ->default(true),
            Toggle::make('options.show_opportunities')
                ->label(__('sections.featured_now.show_opportunities'))
                ->default(true),
            Toggle::make('options.show_story')
                ->label(__('sections.featured_now.show_story'))
                ->default(true),
            TextInput::make('options.limit')
                ->label(__('sections.common.limit'))
                ->integer()
                ->minValue(1)
                ->maxValue(6)
                ->default(3),
        ];
    }
}
