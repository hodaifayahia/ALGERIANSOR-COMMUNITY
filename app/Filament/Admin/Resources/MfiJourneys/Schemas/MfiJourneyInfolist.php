<?php

namespace App\Filament\Admin\Resources\MfiJourneys\Schemas;

use App\Models\MfiJourney;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

/**
 * One MFI journey for the committee (Phase 7 contract §8.2): details and the latest Lean Canvas.
 */
class MfiJourneyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('incubator.sections.details'))
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('student.display_name')->label(__('models.attributes.student')),
                    TextEntry::make('venture_name')->label(__('models.attributes.venture_name'))->placeholder(__('admin.common.not_set')),
                    TextEntry::make('stage')->label(__('models.attributes.stage'))->badge(),
                    TextEntry::make('tagline')->label(__('models.attributes.tagline'))->placeholder(__('admin.common.not_set')),
                    TextEntry::make('mentor.display_name')->label(__('models.attributes.mentor'))->placeholder(__('admin.common.not_set')),
                    TextEntry::make('project.title')->label(__('models.attributes.project'))->placeholder(__('admin.common.not_set')),
                    IconEntry::make('is_social_enterprise')->label(__('models.attributes.is_social_enterprise'))->boolean(),
                    IconEntry::make('is_public')->label(__('incubator.fields.is_public_short'))->boolean(),
                    TextEntry::make('launched_at')->label(__('models.attributes.launched_at'))->dateTime()->placeholder(__('admin.common.not_set')),
                ]),
            Section::make(__('incubator.sections.canvas'))
                ->columnSpanFull()
                ->schema([
                    View::make('filament.incubator.partials.canvas')
                        ->viewData(fn (?MfiJourney $record): array => ['canvas' => $record?->latestCanvas]),
                ]),
        ]);
    }
}
