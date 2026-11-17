<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\TextInput;

/**
 * `install_guide`: the installation steps. A step's key also selects its screenshot (site image `install.<key>`:
 * download, allow, open, sign_in).
 */
class InstallGuideSectionForm extends SectionForm
{
    public const int MAX_STEPS = 8;

    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            self::items('content.steps', __('pages.section_forms.fields.steps'), [
                TextInput::make('key')
                    ->label(__('pages.section_forms.fields.step_key'))
                    ->helperText(__('pages.section_forms.hints.step_key'))
                    ->required()
                    ->maxLength(40)
                    ->alphaDash(),
                self::translatable('title', __('pages.section_forms.fields.title'), 120),
                self::translatable('text', __('pages.section_forms.fields.text'), 600, multiline: true, required: false),
            ], min: 1, max: self::MAX_STEPS),
        ];
    }
}
