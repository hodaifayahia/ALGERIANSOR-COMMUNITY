<?php

namespace App\Filament\Admin\Resources\PublicPages;

use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\Pages\ListPublicPages;
use App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage;
use App\Filament\Admin\Resources\PublicPages\RelationManagers\SectionsRelationManager;
use App\Filament\Admin\Resources\PublicPages\Schemas\PublicPageForm;
use App\Filament\Admin\Resources\PublicPages\Tables\PublicPagesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\PublicPage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The section builder of the public site (contract §0.1.1, §9.2): one record per PublicPageKey (seeded, never
 * created or deleted here). The edit page holds the page's SEO metadata and its ordered sections (reorder by drag and
 * drop or with the visible Move up / Move down buttons, show/hide, per-section content and SEO text); the preview page
 * shows the page as visitors see it, hidden sections included, in each locale, width and hero variant.
 * Platform-level (ADR P3-L); authorized by PublicPagePolicy and PageSectionPolicy (Update:PublicPage).
 */
class PublicPageResource extends Resource
{
    protected static ?string $model = PublicPage::class;

    protected static ?string $slug = 'public-pages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::RectangleStack;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 10;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('pages.resource.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('pages.resource.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pages.resource.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof PublicPage ? (string) $record->key->getLabel() : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return PublicPageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PublicPagesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            'sections' => SectionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPublicPages::route('/'),
            'edit' => EditPublicPage::route('/{record}/edit'),
            'preview' => PreviewPublicPage::route('/{record}/preview'),
        ];
    }
}
