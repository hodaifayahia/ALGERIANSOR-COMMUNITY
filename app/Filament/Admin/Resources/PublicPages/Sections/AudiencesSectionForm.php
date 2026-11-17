<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

/**
 * Admin form of "Made for you" (contract §3.2 `audiences`): one card per audience (identifier, icon, image, title,
 * value, button label and link, "learn more" link). Links pass the safe-URL rule (§9.3).
 */
class AudiencesSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.cards', __('sections.audiences.cards'), [
                FeatureTourSectionForm::key(),
                self::icon('icon'),
                self::siteImage('image'),
                self::translatable('title', __('sections.common.title'), 80),
                self::translatable('value', __('sections.audiences.value'), 300, multiline: true, required: false),
                self::translatable('cta', __('sections.common.cta'), 60, required: false),
                self::href('cta_href', __('sections.common.cta_href')),
                self::href('more_href', __('sections.common.more_href')),
            ], max: 6),
        ];
    }
}
