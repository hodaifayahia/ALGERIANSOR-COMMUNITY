<?php

namespace App\Filament\Admin\Resources\MfiJourneys;

use App\Filament\Admin\Resources\MfiJourneys\Pages\ListMfiJourneys;
use App\Filament\Admin\Resources\MfiJourneys\Pages\ViewMfiJourney;
use App\Filament\Admin\Resources\MfiJourneys\RelationManagers\FeedbackRelationManager;
use App\Filament\Admin\Resources\MfiJourneys\RelationManagers\SubmissionsRelationManager;
use App\Filament\Admin\Resources\MfiJourneys\Schemas\MfiJourneyInfolist;
use App\Filament\Admin\Resources\MfiJourneys\Tables\MfiJourneysTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\MfiJourney;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The MFI committee view (Phase 7 contract §8.2): journeys of the administrator's institution, stage submissions,
 * feedback and mentor assignment. Authorised by MfiJourneyPolicy (`*:MfiJourney`).
 */
class MfiJourneyResource extends Resource
{
    protected static ?string $model = MfiJourney::class;

    protected static ?string $slug = 'incubator-journeys';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRocketLaunch;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Projects;

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    /**
     * The committee view follows the `incubator` module flag.
     */
    public static function canAccess(): bool
    {
        return CampusParticipation::featureOn('incubator') && parent::canAccess();
    }

    public static function getModelLabel(): string
    {
        return __('models.mfi_journey.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.mfi_journey.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.mfi_journeys');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof MfiJourney ? ($record->venture_name ?? __('models.mfi_journey.singular')) : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return MfiJourneyInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MfiJourneysTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SubmissionsRelationManager::class,
            FeedbackRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMfiJourneys::route('/'),
            'view' => ViewMfiJourney::route('/{record}'),
        ];
    }
}
