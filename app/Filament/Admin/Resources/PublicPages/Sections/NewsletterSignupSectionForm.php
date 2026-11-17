<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Http\Requests\PublicSite\SubscribeNewsletterRequest;
use Filament\Forms\Components\TextInput;

/**
 * `newsletter_signup`: the placement recorded with each subscription (the page key when empty), for the funnel report.
 */
class NewsletterSignupSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            TextInput::make('options.source')
                ->label(__('engagement.section_forms.source'))
                ->helperText(__('engagement.section_forms.source_help'))
                ->maxLength(40)
                ->regex(SubscribeNewsletterRequest::SOURCE_PATTERN),
        ];
    }
}
