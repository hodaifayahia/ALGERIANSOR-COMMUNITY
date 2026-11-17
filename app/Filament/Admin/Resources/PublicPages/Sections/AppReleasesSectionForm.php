<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Support\PublicSite\Sections\Presenters\AppReleasesPresenter;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;

/**
 * `app_releases`: how many published releases the history lists (releases are managed in Website → App releases).
 */
class AppReleasesSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.app_releases')),
            TextInput::make('options.limit')
                ->label(__('pages.section_forms.fields.limit'))
                ->integer()
                ->minValue(1)
                ->maxValue(AppReleasesPresenter::MAX_LIMIT)
                ->default(AppReleasesPresenter::DEFAULT_LIMIT)
                ->required(),
        ];
    }
}
