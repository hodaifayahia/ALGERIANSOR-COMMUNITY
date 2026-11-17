<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `story_timeline`: the two sub-headings. The story, the milestones and the awards are company facts edited on the
 * company profile page (Website → Company profile → Values & story).
 */
class StoryTimelineSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.company_profile')),
            self::translatable('content.story_heading', __('pages.section_forms.fields.story_heading'), 120, required: false),
            self::translatable('content.timeline_heading', __('pages.section_forms.fields.timeline_heading'), 120, required: false),
        ];
    }
}
