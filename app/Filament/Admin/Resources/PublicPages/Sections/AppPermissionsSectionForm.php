<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\TextInput;

/**
 * `app_permissions`: each Android permission the app asks for, with an icon and why it is needed, plus a closing note.
 */
class AppPermissionsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            self::items('content.items', __('pages.section_forms.fields.permissions'), [
                TextInput::make('key')
                    ->label(__('pages.section_forms.fields.key'))
                    ->required()
                    ->maxLength(40)
                    ->alphaDash(),
                self::icon('icon'),
                self::translatable('title', __('pages.section_forms.fields.title'), 80),
                self::translatable('text', __('pages.section_forms.fields.text'), 400, multiline: true),
            ], min: 1, max: 8),
            self::translatable('content.note', __('pages.section_forms.fields.note'), 300, multiline: true, required: false),
        ];
    }
}
