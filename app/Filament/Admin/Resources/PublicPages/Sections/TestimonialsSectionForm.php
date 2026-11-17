<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\TestimonialAudience;
use App\Support\PublicSite\Sections\Presenters\TestimonialsPresenter;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Support\Contracts\HasLabel;

/**
 * Settings of the testimonials section: eyebrow, audiences shown (none = every audience), maximum number and the
 * consent note. The testimonials themselves are managed in Website → Testimonials.
 */
class TestimonialsSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('site-content.sections.eyebrow'), 80, required: false),
            CheckboxList::make('options.audiences')
                ->label(__('site-content.sections.testimonials.audiences'))
                ->helperText(__('site-content.sections.testimonials.audiences_help'))
                ->options(self::enumOptions(TestimonialAudience::cases()))
                ->columns(2),
            TextInput::make('options.limit')
                ->label(__('site-content.sections.testimonials.limit'))
                ->integer()
                ->minValue(1)
                ->maxValue(TestimonialsPresenter::MAX_LIMIT)
                ->default(TestimonialsPresenter::DEFAULT_LIMIT)
                ->required(),
            Toggle::make('options.show_consent_note')
                ->label(__('site-content.sections.testimonials.show_consent_note'))
                ->default(true),
        ];
    }

    /**
     * Value => translated label of enum cases implementing HasLabel.
     *
     * @param  list<\BackedEnum&HasLabel>  $cases
     * @return array<string, string>
     */
    public static function enumOptions(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[(string) $case->value] = (string) $case->getLabel();
        }

        return $options;
    }
}
