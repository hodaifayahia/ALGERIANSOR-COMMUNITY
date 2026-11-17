<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\TeamGroup;
use Filament\Forms\Components\CheckboxList;

/**
 * Settings of the team section: eyebrow and the groups shown (none = every group). Team members are managed in
 * Website → Team.
 */
class TeamSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('site-content.sections.eyebrow'), 80, required: false),
            CheckboxList::make('options.groups')
                ->label(__('site-content.sections.team.groups'))
                ->helperText(__('site-content.sections.team.groups_help'))
                ->options(TestimonialsSectionForm::enumOptions(TeamGroup::cases()))
                ->columns(2),
        ];
    }
}
