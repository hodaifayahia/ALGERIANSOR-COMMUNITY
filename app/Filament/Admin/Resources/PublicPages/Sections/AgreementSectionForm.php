<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `agreement`: an optional link under the agreement summary (label and site path, anchor or http(s) address). The
 * agreement itself is the primary agreement of the agreements registry (read through AgreementSource, ADR P8-D).
 */
class AgreementSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('agreements.section_note')),
            self::translatable('content.link_label', __('pages.section_forms.fields.link_label'), 80, required: false),
            self::href('content.link_href', __('pages.section_forms.fields.link_href')),
        ];
    }
}
