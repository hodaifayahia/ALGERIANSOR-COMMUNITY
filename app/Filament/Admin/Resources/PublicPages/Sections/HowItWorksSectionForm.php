<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\Toggle;

/**
 * Admin form of "How it works" (contract §3.2 `how_it_works`): the steps and the explainer video switch (the video
 * link itself is a company profile field).
 */
class HowItWorksSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.steps', __('sections.how_it_works.steps'), [
                FeatureTourSectionForm::key(),
                self::icon('icon'),
                self::translatable('title', __('sections.common.title'), 80),
                self::translatable('text', __('sections.common.text'), 300, multiline: true, required: false),
            ], max: 8),
            Toggle::make('options.show_video')
                ->label(__('sections.how_it_works.show_video'))
                ->helperText(__('sections.how_it_works.show_video_help')),
            self::translatable('content.video_heading', __('sections.how_it_works.video_heading'), 120, required: false),
        ];
    }
}
