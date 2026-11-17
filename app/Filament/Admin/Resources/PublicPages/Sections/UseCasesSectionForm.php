<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Models\Cause;
use App\Support\PublicSite\LocalizedValue;
use Filament\Forms\Components\Select;

/**
 * Admin form of concrete examples (contract §3.2 `use_cases`): identifier, icon, illustration (site image key),
 * related cause (by slug), title and text.
 */
class UseCasesSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::items('content.items', __('sections.use_cases.items'), [
                FeatureTourSectionForm::key(),
                self::icon('icon'),
                self::siteImage('image')->label(__('sections.use_cases.image')),
                Select::make('cause')
                    ->label(__('sections.use_cases.cause'))
                    ->options(fn (): array => self::causeOptions())
                    ->searchable()
                    ->native(false),
                self::translatable('title', __('sections.common.title'), 120),
                self::translatable('text', __('sections.common.text'), 400, multiline: true, required: false),
            ], max: 8),
        ];
    }

    /**
     * Active causes by slug (shared causes and institution causes alike: the slug is only a label link).
     *
     * @return array<string, string>
     */
    public static function causeOptions(): array
    {
        $locale = app()->getLocale();
        $options = [];

        foreach (Cause::withoutInstitutionScope()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() as $cause) {
            $name = LocalizedValue::resolve($cause->getTranslations('name'), $locale);
            $options[$cause->slug] = is_string($name) && $name !== '' ? $name : $cause->slug;
        }

        return $options;
    }
}
