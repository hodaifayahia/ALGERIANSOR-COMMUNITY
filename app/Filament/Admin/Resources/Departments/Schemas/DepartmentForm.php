<?php

namespace App\Filament\Admin\Resources\Departments\Schemas;

use App\Filament\Admin\Resources\Faculties\RelationManagers\DepartmentsRelationManager;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Faculty;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Department form, shared with the departments tab of the faculty pages (where the faculty is implied).
 */
class DepartmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.departments.sections.details'))
                    ->icon(Heroicon::OutlinedRectangleGroup)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('faculty_id')
                            ->label(__('models.attributes.faculty'))
                            ->options(fn (): array => Faculty::query()
                                ->ordered()
                                ->get()
                                ->mapWithKeys(fn (Faculty $faculty): array => [$faculty->getKey() => $faculty->name])
                                ->all())
                            ->searchable()
                            ->required()
                            ->hiddenOn(DepartmentsRelationManager::class)
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label(__('models.attributes.code'))
                            ->maxLength(30)
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->default(true),
                    ]),
                Section::make(__('admin.departments.sections.translations'))
                    ->description(__('admin.fields.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('name')
                                ->label(__('admin.fields.name'))
                                ->required($isRequired)
                                ->maxLength(255),
                        ]),
                    ]),
            ]);
    }
}
