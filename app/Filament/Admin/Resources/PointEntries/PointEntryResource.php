<?php

namespace App\Filament\Admin\Resources\PointEntries;

use App\Filament\Admin\Resources\PointEntries\Pages\ListPointEntries;
use App\Filament\Admin\Resources\PointEntries\Tables\PointEntriesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\PointEntry;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * The points ledger (Phase 8 contract §8.2, ADR P8-H): read-only list of the institution and the "adjust points"
 * action. Authorised by PointEntryPolicy (append-only) while `gamification` is on.
 */
class PointEntryResource extends Resource
{
    protected static ?string $model = PointEntry::class;

    protected static ?string $slug = 'point-entries';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Recognition;

    protected static ?int $navigationSort = 20;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    /**
     * Follows the `gamification` module flag.
     */
    public static function canAccess(): bool
    {
        return CampusParticipation::featureOn('gamification') && parent::canAccess();
    }

    public static function getModelLabel(): string
    {
        return __('models.point_entry.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.point_entry.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.point_entries');
    }

    public static function table(Table $table): Table
    {
        return PointEntriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPointEntries::route('/'),
        ];
    }
}
