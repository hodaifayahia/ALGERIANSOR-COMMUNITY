<?php

namespace App\Filament\Admin\Resources\Institutions\Schemas;

use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Institution;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Institution page: identification and figures, the translations, then the registration rules.
 */
class InstitutionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('institutions.sections.identity'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ImageEntry::make('logo')
                            ->label(__('models.attributes.logo'))
                            ->state(fn (Institution $record): ?string => $record->logoUrl('card'))
                            ->alt(fn (Institution $record): string => __('institutions.table.logo_alt', ['name' => $record->name]))
                            ->imageHeight(96)
                            ->placeholder(__('institutions.fields.no_logo')),
                        TextEntry::make('code')
                            ->label(__('models.attributes.code'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('primary')
                            ->hiddenLabel()
                            ->state(fn (Institution $record): ?string => $record->isPrimary() ? __('institutions.fields.primary') : null)
                            ->badge()
                            ->color('primary')
                            ->visible(fn (Institution $record): bool => $record->isPrimary()),
                        TextEntry::make('slug')
                            ->label(__('models.attributes.slug'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('website')
                            ->label(__('models.attributes.website'))
                            ->url(fn (Institution $record): ?string => $record->website)
                            ->openUrlInNewTab()
                            ->placeholder(__('institutions.fields.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('users_count')
                            ->label(__('models.attributes.users_count'))
                            ->numeric(),
                        TextEntry::make('faculties_count')
                            ->label(__('models.attributes.faculties_count'))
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
                Section::make(__('institutions.sections.translations'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        ...Translations::entries('name', __('institutions.fields.name')),
                        ...Translations::entries('short_name', __('models.attributes.short_name')),
                        ...Translations::entries('city', __('models.attributes.city')),
                    ]),
                Section::make(__('institutions.sections.registration'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->columnSpan(['lg' => 2])
                    ->columnStart(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('email_domains')
                            ->label(__('models.attributes.email_domains'))
                            ->state(fn (Institution $record): array => $record->normalizedEmailDomains())
                            ->badge()
                            ->color('gray')
                            ->placeholder(__('institutions.fields.not_set'))
                            ->extraAttributes(['dir' => 'ltr'])
                            ->columnSpanFull(),
                        IconEntry::make('restrict_email_domains')
                            ->label(__('models.attributes.restrict_email_domains'))
                            ->boolean(),
                        IconEntry::make('registration_open')
                            ->label(__('models.attributes.registration_open'))
                            ->boolean(),
                        IconEntry::make('teachers_require_approval')
                            ->label(__('models.attributes.teachers_require_approval'))
                            ->boolean(),
                        IconEntry::make('staff_require_approval')
                            ->label(__('models.attributes.staff_require_approval'))
                            ->boolean(),
                    ]),
            ]);
    }
}
