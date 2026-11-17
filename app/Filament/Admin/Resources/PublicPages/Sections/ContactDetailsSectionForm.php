<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\Toggle;

/**
 * `contact_details`: the headings of the map and social blocks and the press variant. The details themselves are edited
 * in the general settings and the company profile.
 */
class ContactDetailsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.map_heading', __('engagement.section_forms.map_heading'), 120, required: false),
            self::translatable('content.social_heading', __('engagement.section_forms.social_heading'), 120, required: false),
            Toggle::make('options.press')
                ->label(__('engagement.section_forms.press'))
                ->helperText(__('engagement.section_forms.press_help')),
        ];
    }
}
