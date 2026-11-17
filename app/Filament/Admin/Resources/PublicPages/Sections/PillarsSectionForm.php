<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\TextInput;

/**
 * Admin form of the programme pillars (contract §3.2 `pillars`): identifier, short code, icon, link, related module
 * (a pillar shows "Coming soon" without a link while its module is not available), name and description.
 */
class PillarsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.items', __('sections.pillars.items'), [
                FeatureTourSectionForm::key(),
                TextInput::make('code')
                    ->label(__('sections.pillars.code'))
                    ->maxLength(8)
                    ->regex('/^[A-Z0-9]+$/'),
                self::icon('icon'),
                self::href('href', __('sections.pillars.href')),
                FeatureTourSectionForm::module('feature_flag'),
                self::translatable('name', __('sections.pillars.name'), 120),
                self::translatable('value', __('sections.pillars.value'), 300, multiline: true, required: false),
            ], max: 12),
        ];
    }
}
