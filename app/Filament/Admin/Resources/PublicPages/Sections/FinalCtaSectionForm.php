<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Section;

/**
 * Admin form of the closing invitation (contract §3.2 `final_cta`): text, main button, optional second button, and
 * the app and contact button labels used when there is no second button.
 */
class FinalCtaSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::translatable('content.text', __('sections.final_cta.text'), 400, multiline: true, required: false),
            self::translatable('content.join', __('sections.final_cta.join'), 60, required: false),
            self::href('content.primary_href', __('sections.final_cta.primary_href')),
            Section::make()
                ->description(__('sections.final_cta.secondary_help'))
                ->schema([
                    self::translatable('content.secondary_label', __('sections.final_cta.secondary_label'), 60, required: false),
                    self::href('content.secondary_href', __('sections.final_cta.secondary_href')),
                    self::translatable('content.download', __('sections.final_cta.download'), 60, required: false),
                    self::translatable('content.download_prerelease', __('sections.final_cta.download_prerelease'), 60, required: false),
                    self::translatable('content.contact', __('sections.final_cta.contact'), 60, required: false),
                ]),
        ];
    }
}
