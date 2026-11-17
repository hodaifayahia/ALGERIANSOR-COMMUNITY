<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\ContactCategory;
use Filament\Forms\Components\CheckboxList;

/**
 * `contact_form`: the topics offered in the form (all when none is ticked). The labels and the consent text of the form
 * are interface strings, not CMS content.
 */
class ContactFormSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            CheckboxList::make('options.categories')
                ->label(__('engagement.section_forms.categories'))
                ->helperText(__('engagement.section_forms.categories_help'))
                ->options(ContactCategory::options())
                ->columns(2),
        ];
    }
}
