<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `brand_assets`: the logo usage note. The logos are uploaded in Settings → General settings; the university's logo
 * on its institution record (display only).
 */
class BrandAssetsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.brand_assets')),
            self::translatable('content.usage_note', __('pages.section_forms.fields.usage_note'), 600, multiline: true, required: false),
        ];
    }
}
