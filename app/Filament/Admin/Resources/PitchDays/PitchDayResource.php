<?php

namespace App\Filament\Admin\Resources\PitchDays;

use App\Filament\Admin\Resources\PitchDays\Pages\CreatePitchDay;
use App\Filament\Admin\Resources\PitchDays\Pages\EditPitchDay;
use App\Filament\Admin\Resources\PitchDays\Pages\ListPitchDays;
use App\Filament\Admin\Resources\PitchDays\Pages\ViewPitchDay;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\EntriesRelationManager;
use App\Filament\Admin\Resources\PitchDays\RelationManagers\JurorsRelationManager;
use App\Filament\Admin\Resources\PitchDays\Schemas\PitchDayForm;
use App\Filament\Admin\Resources\PitchDays\Tables\PitchDaysTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\PitchDay;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Pitch days (Phase 7 contract §8.2): CRUD, jurors and entries, scoring and closing. Authorised by PitchDayPolicy
 * (`*:PitchDay`).
 */
class PitchDayResource extends Resource
{
    protected static ?string $model = PitchDay::class;

    protected static ?string $slug = 'pitch-days';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Projects;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    /**
     * Pitch days follow the `incubator` module flag.
     */
    public static function canAccess(): bool
    {
        return CampusParticipation::featureOn('incubator') && parent::canAccess();
    }

    public static function getModelLabel(): string
    {
        return __('models.pitch_day.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.pitch_day.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.pitch_days');
    }

    public static function form(Schema $schema): Schema
    {
        return PitchDayForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PitchDaysTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            JurorsRelationManager::class,
            EntriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPitchDays::route('/'),
            'create' => CreatePitchDay::route('/create'),
            'view' => ViewPitchDay::route('/{record}'),
            'edit' => EditPitchDay::route('/{record}/edit'),
        ];
    }
}
