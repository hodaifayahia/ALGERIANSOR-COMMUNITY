<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

/**
 * Admin form of a page header (contract §3.2 `page_hero`): the heading and intro are the generic fields (the heading
 * is the page's `h1`); this form adds the buttons, the illustration (site image key) and a note.
 */
class PageHeroSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::translatable('content.primary_cta', __('sections.common.primary_cta'), 60, required: false),
            self::href('content.primary_href', __('sections.common.primary_href')),
            self::translatable('content.secondary_cta', __('sections.common.secondary_cta'), 60, required: false),
            self::href('content.secondary_href', __('sections.common.secondary_href')),
            self::siteImage('content.image')->label(__('sections.page_hero.image')),
            self::translatable('content.note', __('sections.page_hero.note'), 300, multiline: true, required: false),
        ];
    }
}
