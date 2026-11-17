<?php

namespace App\Filament\Admin\Resources\Badges;

use App\Filament\Admin\Resources\Badges\Pages\CreateBadge;
use App\Filament\Admin\Resources\Badges\Pages\EditBadge;
use App\Filament\Admin\Resources\Badges\Pages\ListBadges;
use App\Filament\Admin\Resources\Badges\RelationManagers\HoldersRelationManager;
use App\Filament\Admin\Resources\Badges\Schemas\BadgeForm;
use App\Filament\Admin\Resources\Badges\Tables\BadgesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Badge;
use App\Support\Campus\CampusParticipation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * The badge catalogue (Phase 8 contract §8.2, ADR P8-I): CRUD and the holders (manual award / revoke). Authorised by
 * BadgePolicy (`*:Badge`, `Award:Badge`) while `gamification` is on.
 */
class BadgeResource extends Resource
{
    protected static ?string $model = Badge::class;

    protected static ?string $slug = 'badges';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Recognition;

    protected static ?int $navigationSort = 10;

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
        return __('models.badge.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.badge.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.badges');
    }

    public static function form(Schema $schema): Schema
    {
        return BadgeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BadgesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            HoldersRelationManager::class,
        ];
    }

    /**
     * Trashed badges stay reachable (restore / force delete from the table, edit to inspect holders).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBadges::route('/'),
            'create' => CreateBadge::route('/create'),
            'edit' => EditBadge::route('/{record}/edit'),
        ];
    }
}
