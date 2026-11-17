<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Support\PublicSite\Sections\Presenters\MediaMentionsPresenter;
use Filament\Forms\Components\TextInput;

/**
 * Settings of the "In the media" section: eyebrow and the maximum number of mentions (latest first). Mentions are
 * managed in Website → Media mentions.
 */
class MediaMentionsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('site-content.sections.eyebrow'), 80, required: false),
            TextInput::make('options.limit')
                ->label(__('site-content.sections.media_mentions.limit'))
                ->integer()
                ->minValue(1)
                ->maxValue(MediaMentionsPresenter::MAX_LIMIT)
                ->default(MediaMentionsPresenter::DEFAULT_LIMIT)
                ->required(),
        ];
    }
}
