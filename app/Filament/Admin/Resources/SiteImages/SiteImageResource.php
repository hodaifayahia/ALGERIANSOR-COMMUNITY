<?php

namespace App\Filament\Admin\Resources\SiteImages;

use App\Filament\Admin\Resources\SiteImages\Pages\EditSiteImage;
use App\Filament\Admin\Resources\SiteImages\Pages\ListSiteImages;
use App\Filament\Admin\Resources\SiteImages\Schemas\SiteImageForm;
use App\Filament\Admin\Resources\SiteImages\Tables\SiteImagesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\SiteImage;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Swappable images of the public site (contract §9.2, §9.4, owner decision 0.3.1): one row per key of
 * SiteImageCatalog, seeded by PublicSiteSeeder (no create, no delete). An upload replaces the default artwork; the
 * original stays on the private disk and only re-encoded conversions (EXIF removed) are public. "Reset to default"
 * deletes the upload. Authorized by SiteImagePolicy (website permission group, national-only content).
 */
class SiteImageResource extends Resource
{
    protected static ?string $model = SiteImage::class;

    protected static ?string $slug = 'site-images';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Photo;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'key';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.site_image.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.site_image.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return SiteImageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SiteImagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSiteImages::route('/'),
            'edit' => EditSiteImage::route('/{record}/edit'),
        ];
    }
}
