<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\Locale;
use Filament\Forms\Components\TextInput;

/**
 * `app_requirements`: one line per requirement in three languages. `{size}` is replaced by the size of the current
 * APK (the line is hidden while no release is published) and `{min_android}` by its minimum Android version.
 */
class AppRequirementsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            self::items('content.items', __('pages.section_forms.fields.requirements'), self::localeInputs(), min: 1, max: 10)
                ->helperText(__('pages.section_forms.hints.requirements')),
        ];
    }

    /**
     * One input per locale; the repeater item itself is the `{ar, fr, en}` translation leaf.
     *
     * @return list<TextInput>
     */
    protected static function localeInputs(): array
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $inputs[] = TextInput::make($locale->value)
                ->label($locale->getLabel())
                ->required($locale === Locale::Ar)
                ->maxLength(160)
                ->extraInputAttributes(['dir' => $locale->direction(), 'lang' => $locale->value]);
        }

        return $inputs;
    }
}
