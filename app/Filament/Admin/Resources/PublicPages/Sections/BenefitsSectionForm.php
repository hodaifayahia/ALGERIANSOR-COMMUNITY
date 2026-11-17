<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

/**
 * Admin form of benefits (contract §3.2 `benefits`): identifier, icon, title and text per benefit.
 */
class BenefitsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.items', __('sections.benefits.items'), [
                FeatureTourSectionForm::key(),
                self::icon('icon'),
                self::translatable('title', __('sections.common.title'), 120),
                self::translatable('text', __('sections.common.text'), 400, multiline: true, required: false),
            ], max: 8),
        ];
    }
}
