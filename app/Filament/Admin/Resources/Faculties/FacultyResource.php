<?php

namespace App\Filament\Admin\Resources\Faculties;

use App\Filament\Admin\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Faculties\Pages\ViewFaculty;
use App\Filament\Admin\Resources\Faculties\RelationManagers\DepartmentsRelationManager;
use App\Filament\Admin\Resources\Faculties\Schemas\FacultyForm;
use App\Filament\Admin\Resources\Faculties\Schemas\FacultyInfolist;
use App\Filament\Admin\Resources\Faculties\Tables\FacultiesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Faculty;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Faculties of the institutions with their departments. Translatable names (Arabic required).
 * A faculty that still has departments or members cannot be deleted (FacultyPolicy) nor change institution.
 * Institution-scoped (ADR-041): faculties of another institution answer 404.
 */
class FacultyResource extends Resource
{
    protected static ?string $model = Faculty::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::BuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Members;

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.faculty.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.faculty.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Faculty ? $record->name : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return FacultyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return FacultyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FacultiesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'departments' => DepartmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaculties::route('/'),
            'create' => CreateFaculty::route('/create'),
            'view' => ViewFaculty::route('/{record}'),
            'edit' => EditFaculty::route('/{record}/edit'),
        ];
    }

    /**
     * Counts used by the delete rule (FacultyPolicy) and the infolist.
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->with('institution')->withCount(['departments', 'profiles']);
    }
}
