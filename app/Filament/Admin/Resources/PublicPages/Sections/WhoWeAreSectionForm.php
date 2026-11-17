<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Section;

/**
 * Admin form of "Who we are" (contract §3.2 `who_we_are`): only the labels; the company texts (summary, mission,
 * vision, values, founding story) are company profile fields, edited on their own page.
 */
class WhoWeAreSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            Section::make()
                ->description(__('sections.common.company_profile_help'))
                ->schema([
                    self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
                    self::translatable('content.mission_label', __('sections.who_we_are.mission_label'), 60, required: false),
                    self::translatable('content.vision_label', __('sections.who_we_are.vision_label'), 60, required: false),
                    self::translatable('content.values_heading', __('sections.who_we_are.values_heading'), 80, required: false),
                    self::translatable('content.story_heading', __('sections.who_we_are.story_heading'), 80, required: false),
                    self::translatable('content.about_link', __('sections.who_we_are.about_link'), 60, required: false),
                ]),
        ];
    }
}
