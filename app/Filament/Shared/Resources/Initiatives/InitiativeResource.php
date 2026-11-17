<?php

namespace App\Filament\Shared\Resources\Initiatives;

use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Resources\Initiatives\Pages\CreateInitiative;
use App\Filament\Shared\Resources\Initiatives\Pages\EditInitiative;
use App\Filament\Shared\Resources\Initiatives\Pages\ListInitiatives;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\HoursRelationManager;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\SessionsRelationManager;
use App\Filament\Shared\Resources\Initiatives\RelationManagers\VolunteersRelationManager;
use App\Filament\Shared\Resources\Initiatives\Schemas\InitiativeForm;
use App\Filament\Shared\Resources\Initiatives\Tables\InitiativesTable;
use App\Models\Initiative;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Volunteering initiatives (Phases 5-6 contract §8.2): causes, dates, slots, sessions, volunteers and hours to review. Shared by /admin (Shield permissions, institution scope) and
 * /teacher (rule-based: only the records the teacher owns, through getEloquentQuery() and InitiativePolicy), registered
 * explicitly in both panel providers (ADR P56-A). Writes go through InitiativeService and VolunteerHoursService.
 */
class InitiativeResource extends Resource
{
    protected static ?string $model = Initiative::class;

    protected static ?string $slug = 'manage/initiatives';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandRaised;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.initiative.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.initiative.plural');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::isTeacherPanel() ? null : NavigationGroup::Activities;
    }

    public static function getNavigationSort(): ?int
    {
        return static::isTeacherPanel() ? 11 : 20;
    }

    public static function getNavigationLabel(): string
    {
        return static::isTeacherPanel() ? __('navigation.pages.my_initiatives') : static::getPluralModelLabel();
    }

    /**
     * Teachers see only their own records; administrators the records of their institution scope.
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (static::isTeacherPanel()) {
            $query->where($query->qualifyColumn('supervisor_id'), Filament::auth()->id() ?? 0);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return InitiativeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InitiativesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SessionsRelationManager::class,
            VolunteersRelationManager::class,
            HoursRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInitiatives::route('/'),
            'create' => CreateInitiative::route('/create'),
            'edit' => EditInitiative::route('/{record}/edit'),
        ];
    }

    protected static function isTeacherPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'teacher';
    }
}
