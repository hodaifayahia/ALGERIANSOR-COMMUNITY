<?php

namespace App\Filament\Admin\Resources\Faculties\Schemas;

use App\Filament\Admin\Resources\Support\Translations;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class FacultyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('admin.faculties.sections.details'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('institution.name')
                            ->label(__('models.attributes.institution')),
                        TextEntry::make('code')
                            ->label(__('models.attributes.code'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('slug')
                            ->label(__('models.attributes.slug'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('departments_count')
                            ->label(__('admin.faculties.fields.departments_count'))
                            ->numeric(),
                        TextEntry::make('profiles_count')
                            ->label(__('models.attributes.members_count'))
                            ->numeric(),
                        TextEntry::make('sort_order')
                            ->label(__('models.attributes.sort_order')),
                        IconEntry::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->boolean(),
                        TextEntry::make('updated_at')
                            ->label(__('models.attributes.updated_at'))
                            ->since()
                            ->isoDateTimeTooltip(),
                    ]),
                Section::make(__('admin.faculties.sections.translations'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        ...Translations::entries('name', __('admin.fields.name')),
                        ...Translations::entries('short_name', __('models.attributes.short_name')),
                        ...Translations::entries('description', __('models.attributes.description')),
                    ]),
            ]);
    }
}
