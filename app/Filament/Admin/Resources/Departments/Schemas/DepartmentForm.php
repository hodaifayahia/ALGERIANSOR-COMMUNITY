<?php

namespace App\Filament\Admin\Resources\Departments\Schemas;

use App\Filament\Admin\Resources\Faculties\RelationManagers\DepartmentsRelationManager;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\UserProfile;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rules\Unique;

/**
 * Department form, shared with the departments tab of the faculty pages (where the faculty is implied).
 *
 * A department belongs to the institution of its faculty (copied by the model, contract D7): the faculty options
 * are the faculties of the view (grouped by institution while every institution is listed), so a faculty of another
 * institution can neither be offered nor submitted. Codes are unique within the faculty's institution (D6).
 * An existing department stays in its institution (only that institution's faculties are offered), and its faculty
 * is locked while member profiles point at it.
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
                            ->options(fn (?Department $record): array => static::facultyOptions($record))
                            ->searchable()
                            ->required()
                            ->disabled(fn (?Department $record): bool => static::hasMembers($record))
                            ->helperText(fn (?Department $record): ?string => static::hasMembers($record) ? __('admin.departments.fields.faculty_locked') : null)
                            ->hiddenOn(DepartmentsRelationManager::class)
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label(__('models.attributes.code'))
                            ->maxLength(30)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, mixed $livewire, ?Department $record): Unique => $rule->where('institution_id', static::institutionFor($get('faculty_id'), $livewire, $record)))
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

    /**
     * Faculties of the view, grouped by institution while every institution is listed. An existing department is
     * only offered the faculties of its own institution: moving it to another institution would leave its members
     * (and their faculty) in the old one, and its slug could clash with a department of the new one (contract D6, D7).
     *
     * @return array<int|string, string|array<int, string>>
     */
    public static function facultyOptions(?Department $record = null): array
    {
        $recordInstitutionId = $record?->exists ? InstitutionFields::of($record) : null;

        $faculties = Faculty::query()
            ->with('institution')
            ->when($recordInstitutionId !== null, fn ($query) => $query->where('institution_id', $recordInstitutionId))
            ->ordered()
            ->get();

        if ($recordInstitutionId !== null || ! InstitutionFields::listsEveryInstitution()) {
            return $faculties
                ->mapWithKeys(fn (Faculty $faculty): array => [(int) $faculty->getKey() => $faculty->name])
                ->all();
        }

        $options = [];

        foreach ($faculties as $faculty) {
            $options[$faculty->institution->name ?? ''][(int) $faculty->getKey()] = $faculty->name;
        }

        return $options;
    }

    /**
     * Whether member profiles still point at the department: its faculty is then locked, since the profiles keep the
     * faculty they were saved with. Counted without the institution scope, so the answer does not depend on the viewer.
     */
    public static function hasMembers(?Department $record): bool
    {
        if (! $record?->exists) {
            return false;
        }

        return UserProfile::withoutInstitutionScope()->where('department_id', $record->getKey())->exists();
    }

    /**
     * Institution of the department after saving: its faculty's (the owner faculty in the faculty's departments tab).
     * The faculty is looked up without the scope only to read its institution; the faculty select validates the
     * faculty itself against the options of the view.
     */
    public static function institutionFor(mixed $facultyId, mixed $livewire = null, ?Department $record = null): ?int
    {
        if ($livewire instanceof RelationManager) {
            $owner = $livewire->getOwnerRecord();

            if ($owner instanceof Faculty) {
                return InstitutionFields::of($owner);
            }
        }

        if (filled($facultyId) && is_numeric($facultyId)) {
            $institutionId = Faculty::withoutInstitutionScope()->whereKey((int) $facultyId)->value('institution_id');

            if ($institutionId !== null) {
                return (int) $institutionId;
            }
        }

        return InstitutionFields::of($record) ?? InstitutionFields::currentId();
    }
}
