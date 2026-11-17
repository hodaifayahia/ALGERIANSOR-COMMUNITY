<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `fact_sheet`: no own content; the fact sheet is generated from the company profile and the live figures. The
 * introduction may contain `{date}` (replaced by the date of those figures).
 */
class FactSheetSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.fact_sheet')),
        ];
    }
}
