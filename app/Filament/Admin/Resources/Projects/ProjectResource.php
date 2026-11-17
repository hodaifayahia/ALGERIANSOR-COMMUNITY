<?php

namespace App\Filament\Admin\Resources\Projects;

use App\Filament\Admin\Resources\Projects\Pages\ListProjects;
use App\Filament\Admin\Resources\Projects\Pages\ViewProject;
use App\Filament\Admin\Resources\Projects\RelationManagers\ReviewsRelationManager;
use App\Filament\Admin\Resources\Projects\Schemas\ProjectInfolist;
use App\Filament\Admin\Resources\Projects\Tables\ProjectsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Project;
use App\Support\Campus\CampusParticipation;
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
 * The SRFP committee view (Phase 7 contract §8.2): projects of the administrator's institution (every institution for
 * national administrators), reviews, decisions and voting windows. Authorised by ProjectPolicy (`*:Project`). No
 * create or edit page: the team writes through its workspace; the view page carries the workflow actions and the
 * Reviews relation manager.
 */
class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    /**
     * Not `projects`: the shared member page MyProjects (`projects`, `projects/{project}`) is discovered in /admin too.
     */
    protected static ?string $slug = 'srfp-projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Projects;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    /**
     * The committee view follows the `projects` module flag.
     */
    public static function canAccess(): bool
    {
        return CampusParticipation::featureOn('projects') && parent::canAccess();
    }

    public static function getModelLabel(): string
    {
        return __('models.project.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.project.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.projects');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Project ? $record->title : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProjectInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProjectsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProjects::route('/'),
            'view' => ViewProject::route('/{record}'),
        ];
    }

    /**
     * Deleted projects stay reachable for restore.
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
