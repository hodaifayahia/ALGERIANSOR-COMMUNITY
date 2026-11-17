<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Support\PublicSite\Sections\Presenters\NewsSocialPresenter;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * `news_social`: eyebrow, the headings and introductions of the newsletter and social blocks, the number of news items
 * and the latest-video switch (the video URL itself is in the company profile).
 */
class NewsSocialSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('engagement.section_forms.eyebrow'), 60, required: false),
            self::translatable('content.newsletter_heading', __('engagement.section_forms.newsletter_heading'), 120, required: false),
            self::translatable('content.newsletter_intro', __('engagement.section_forms.newsletter_intro'), 300, multiline: true, required: false),
            self::translatable('content.social_heading', __('engagement.section_forms.social_heading'), 120, required: false),
            self::translatable('content.social_intro', __('engagement.section_forms.social_intro'), 300, multiline: true, required: false),
            TextInput::make('options.news_limit')
                ->label(__('engagement.section_forms.news_limit'))
                ->integer()
                ->minValue(1)
                ->maxValue(NewsSocialPresenter::MAX_LIMIT)
                ->default(NewsSocialPresenter::DEFAULT_LIMIT)
                ->required(),
            Toggle::make('options.show_latest_video')
                ->label(__('engagement.section_forms.show_latest_video'))
                ->helperText(__('engagement.section_forms.show_latest_video_help'))
                ->default(true),
        ];
    }
}
