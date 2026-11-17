<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `mission_vision_values`: the labels of the three blocks. The mission, vision and values themselves are edited on
 * the company profile page.
 */
class MissionVisionValuesSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.company_profile')),
            self::translatable('content.mission_label', __('pages.section_forms.fields.mission_label'), 60, required: false),
            self::translatable('content.vision_label', __('pages.section_forms.fields.vision_label'), 60, required: false),
            self::translatable('content.values_heading', __('pages.section_forms.fields.values_heading'), 120, required: false),
        ];
    }
}
