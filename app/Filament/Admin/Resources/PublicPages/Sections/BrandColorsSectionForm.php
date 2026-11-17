<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `brand_colors`: no own content; the colours are edited on the company profile page (Press) and follow the brand
 * colours of Settings → Branding.
 */
class BrandColorsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.brand_colors')),
        ];
    }
}
