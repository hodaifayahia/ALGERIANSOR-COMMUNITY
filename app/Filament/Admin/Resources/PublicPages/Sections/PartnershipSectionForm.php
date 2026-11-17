<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Support\PublicSite\Sections\Presenters\PartnershipPresenter;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

/**
 * Admin form of the partnership (contract §3.2 `partnership`): the diagram label, the three parties (name, role,
 * details, icon) and the agreement badge labels. The agreement itself is edited on the company profile page.
 */
class PartnershipSectionForm extends SectionForm
{
    public static function components(): array
    {
        $parties = [];

        foreach (PartnershipPresenter::PARTIES as $party) {
            $parties[] = Section::make(__('sections.partnership.party.'.$party))
                ->description($party === 'faculty' ? __('sections.partnership.party_help') : null)
                ->collapsible()
                ->schema([
                    self::translatable("content.parties.{$party}.name", __('sections.partnership.name'), 200),
                    self::translatable("content.parties.{$party}.role", __('sections.partnership.role'), 120, required: false),
                    self::translatable("content.parties.{$party}.detail", __('sections.partnership.detail'), 400, multiline: true, required: false),
                    self::icon("content.parties.{$party}.icon"),
                ]);
        }

        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::translatable('content.diagram_label', __('sections.partnership.diagram_label'), 200, required: false),
            ...$parties,
            self::translatable('content.agreement_label', __('sections.partnership.agreement_label'), 80, required: false),
            self::translatable('content.agreement_link', __('sections.partnership.agreement_link'), 80, required: false),
            Toggle::make('options.show_agreement_badge')
                ->label(__('sections.partnership.show_agreement_badge'))
                ->default(true),
        ];
    }
}
