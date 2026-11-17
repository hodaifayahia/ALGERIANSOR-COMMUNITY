<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `official_descriptions`: no own content; the descriptions and boilerplates are edited on the company profile page
 * (Programme, Press).
 */
class OfficialDescriptionsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.descriptions')),
        ];
    }
}
