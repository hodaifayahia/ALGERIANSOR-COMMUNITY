<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

/**
 * `app_troubleshooting`: question and answer pairs for common installation and sign-in problems.
 */
class AppTroubleshootingSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            self::items('content.items', __('pages.section_forms.fields.issues'), [
                self::translatable('question', __('pages.section_forms.fields.question'), 200),
                self::translatable('answer', __('pages.section_forms.fields.answer'), 1000, multiline: true),
            ], min: 1, max: 12),
        ];
    }
}
