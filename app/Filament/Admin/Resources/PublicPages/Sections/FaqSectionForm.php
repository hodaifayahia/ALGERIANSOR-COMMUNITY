<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\FaqCategory;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;

/**
 * Settings of the FAQ section: eyebrow, categories shown (none = every category) and the link to the contact page.
 * Questions are managed in Website → FAQ.
 */
class FaqSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('site-content.sections.eyebrow'), 80, required: false),
            CheckboxList::make('options.categories')
                ->label(__('site-content.sections.faq.categories'))
                ->helperText(__('site-content.sections.faq.categories_help'))
                ->options(TestimonialsSectionForm::enumOptions(FaqCategory::cases()))
                ->columns(3),
            Toggle::make('options.show_more_link')
                ->label(__('site-content.sections.faq.show_more_link'))
                ->default(true),
        ];
    }
}
