<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Support\PublicSite\Sections\Presenters\HeroPresenter;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;

/**
 * Admin form of the app showcase (contract §3.2 `app_showcase`): the screens (site images `app.screen.*`, swapped
 * on the site images page), the advantages and the "coming soon" block. Release facts come from the app releases.
 */
class AppShowcaseSectionForm extends SectionForm
{
    public static function components(): array
    {
        $screens = [];

        foreach (HeroPresenter::SCREENS as $screen) {
            $screens[$screen] = __('sections.screens.'.$screen);
        }

        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.screens', __('sections.app_showcase.screens'), [
                Select::make('key')
                    ->label(__('sections.app_showcase.screen'))
                    ->options($screens)
                    ->in(array_keys($screens))
                    ->required()
                    ->native(false),
                self::translatable('label', __('sections.common.label'), 80, required: false),
            ], max: 5),
            self::translatable('content.advantages_heading', __('sections.app_showcase.advantages_heading'), 120, required: false),
            self::items('content.advantages', __('sections.app_showcase.advantages'), [
                FeatureTourSectionForm::key(),
                self::icon('icon'),
                self::translatable('title', __('sections.common.title'), 80),
                self::translatable('text', __('sections.common.text'), 300, multiline: true, required: false),
            ], max: 8),
            Section::make(__('sections.app_showcase.prerelease'))
                ->collapsible()
                ->schema([
                    self::translatable('content.prerelease.badge', __('sections.app_showcase.prerelease_badge'), 40, required: false),
                    self::translatable('content.prerelease.heading', __('sections.app_showcase.prerelease_heading'), 120, required: false),
                    self::translatable('content.prerelease.text', __('sections.app_showcase.prerelease_text'), 400, multiline: true, required: false),
                    self::translatable('content.prerelease.cta', __('sections.app_showcase.prerelease_cta'), 60, required: false),
                ]),
        ];
    }
}
