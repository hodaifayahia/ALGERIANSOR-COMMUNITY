<?php

namespace App\Filament\Admin\Resources\Faculties\Schemas;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Faculty;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Unique;

/**
 * Faculty form: institution (national administrators only), code, order and activation, then the names and
 * description in Arabic (required), French and English. The URL slug is generated once from the French name and
 * never changes; codes and slugs are unique within one institution (contract D6).
 *
 * Institution administrators create faculties in their own institution (BelongsToInstitution fills it). A faculty
 * that already has departments or members cannot change institution: the select is disabled, and the model refuses
 * the change anyway.
 */
class FacultyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.faculties.sections.details'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        InstitutionFields::select()
                            ->required()
                            ->live()
                            ->disabled(fn (?Faculty $record): bool => $record?->hasDependents() ?? false)
                            ->helperText(fn (?Faculty $record): ?string => ($record?->hasDependents() ?? false) ? __('admin.faculties.fields.institution_locked') : null)
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label(__('models.attributes.code'))
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, ?Faculty $record): Unique => $rule->where('institution_id', static::institutionFor($get, $record)))
                            ->helperText(__('admin.faculties.fields.code_help'))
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
                            ->helperText(__('admin.faculties.fields.is_active_help'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('admin.faculties.sections.translations'))
                    ->description(__('admin.fields.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('name')
                                ->label(__('admin.fields.name'))
                                ->required($isRequired)
                                ->maxLength(255),
                            TextInput::make('short_name')
                                ->label(__('models.attributes.short_name'))
                                ->maxLength(120),
                            Textarea::make('description')
                                ->label(__('models.attributes.description'))
                                ->rows(3)
                                ->maxLength(2000),
                        ]),
                    ]),
            ]);
    }

    /**
     * The faculty's institution after saving: the national administrator's choice (the record's own while the select
     * is locked), else the signed-in member's institution.
     */
    public static function institutionFor(Get $get, ?Faculty $record): ?int
    {
        if ($record !== null && $record->hasDependents()) {
            return InstitutionFields::of($record);
        }

        return InstitutionFields::resolve($get('institution_id')) ?? InstitutionFields::of($record);
    }
}
