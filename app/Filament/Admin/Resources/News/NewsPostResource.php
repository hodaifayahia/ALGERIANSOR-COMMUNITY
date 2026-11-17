<?php

namespace App\Filament\Admin\Resources\News;

use App\Filament\Admin\Resources\News\Pages\CreateNewsPost;
use App\Filament\Admin\Resources\News\Pages\EditNewsPost;
use App\Filament\Admin\Resources\News\Pages\ListNewsPosts;
use App\Filament\Admin\Resources\News\Schemas\NewsPostForm;
use App\Filament\Admin\Resources\News\Tables\NewsPostsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\NewsPost;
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
 * News articles (Phase 8 contract §8.2, ADR P8-F): CRUD through NewsService, publish now / unpublish, view on site.
 * Platform-level; authorised by NewsPostPolicy (`*:NewsPost`, the media cell has all but ForceDelete).
 */
class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static ?string $slug = 'news';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 80;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.news_post.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.news_post.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.news_posts');
    }

    public static function form(Schema $schema): Schema
    {
        return NewsPostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsPostsTable::configure($table);
    }

    /**
     * Trashed articles stay reachable (restore, permanent deletion).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsPosts::route('/'),
            'create' => CreateNewsPost::route('/create'),
            'edit' => EditNewsPost::route('/{record}/edit'),
        ];
    }
}
