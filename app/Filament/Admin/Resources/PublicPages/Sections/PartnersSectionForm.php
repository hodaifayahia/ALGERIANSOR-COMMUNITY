<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\PartnerTier;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;

/**
 * Settings of the partners section: eyebrow, display tiers shown (organisations without a tier are always shown last),
 * signed agreements and the "Become a partner" link. Which organisations appear is decided on each organisation's
 * record (Partnerships → Organizations: shown publicly, tier, order, logo).
 */
class PartnersSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('site-content.sections.eyebrow'), 80, required: false),
            CheckboxList::make('options.tiers')
                ->label(__('site-content.sections.partners.tiers'))
                ->helperText(__('site-content.sections.partners.tiers_help'))
                ->options(TestimonialsSectionForm::enumOptions(PartnerTier::cases()))
                ->columns(3),
            Toggle::make('options.show_agreements')
                ->label(__('site-content.sections.partners.show_agreements'))
                ->default(true),
            Toggle::make('options.show_become_partner')
                ->label(__('site-content.sections.partners.show_become_partner'))
                ->default(true),
        ];
    }
}
