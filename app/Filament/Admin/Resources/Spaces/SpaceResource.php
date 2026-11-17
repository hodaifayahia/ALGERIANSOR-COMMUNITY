<?php

namespace App\Filament\Admin\Resources\Spaces;

use App\Filament\Admin\Resources\Spaces\Pages\CreateSpace;
use App\Filament\Admin\Resources\Spaces\Pages\EditSpace;
use App\Filament\Admin\Resources\Spaces\Pages\ListSpaces;
use App\Filament\Admin\Resources\Spaces\RelationManagers\MembersRelationManager;
use App\Filament\Admin\Resources\Spaces\RelationManagers\PostsRelationManager;
use App\Filament\Admin\Resources\Spaces\Schemas\SpaceForm;
use App\Filament\Admin\Resources\Spaces\Tables\SpacesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Space;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Community spaces and clubs of the institutions (Phase 4 contract §8.3, ADR P4-K: clubs are created here only).
 * Authorised by SpacePolicy (`community` permission group, institution-scoped); members and posts are managed in
 * the relation managers through SpaceMembership and ModerationService.
 */
class SpaceResource extends Resource
{
    protected static ?string $model = Space::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::UserGroup;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Community;

    protected static ?int $navigationSort = 10;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.space.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.space.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Space ? $record->name : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return SpaceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpacesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
            PostsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpaces::route('/'),
            'create' => CreateSpace::route('/create'),
            'edit' => EditSpace::route('/{record}/edit'),
        ];
    }

    /**
     * Deleted spaces stay reachable for restoring or erasing them (trashed filter, edit page).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
