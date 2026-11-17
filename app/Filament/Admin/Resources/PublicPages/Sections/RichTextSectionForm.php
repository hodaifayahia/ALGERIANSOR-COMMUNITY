<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Section;

/**
 * Admin form of free text (contract §3.2 `rich_text`): a translatable body in limited Markdown, rendered only through
 * SafeMarkdown (raw HTML is removed).
 */
class RichTextSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            Section::make()
                ->description(__('sections.rich_text.body_help'))
                ->schema([
                    self::translatable('content.body', __('sections.rich_text.body'), 10000, multiline: true),
                ]),
        ];
    }
}
