<?php

namespace App\Filament\Admin\Resources\MediaMentions;

use App\Filament\Admin\Resources\MediaMentions\Pages\CreateMediaMention;
use App\Filament\Admin\Resources\MediaMentions\Pages\EditMediaMention;
use App\Filament\Admin\Resources\MediaMentions\Pages\ListMediaMentions;
use App\Filament\Admin\Resources\MediaMentions\Schemas\MediaMentionForm;
use App\Filament\Admin\Resources\MediaMentions\Tables\MediaMentionsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\MediaMention;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Articles and programmes about the programme ("In the media", contract §9.2): kind, outlet, headline, language of
 * the piece, link (http/https only) and publication date, with an optional outlet logo (raster only, re-encoded).
 * Authorized by MediaMentionPolicy (website permission group, national-only content).
 */
class MediaMentionResource extends Resource
{
    protected static ?string $model = MediaMention::class;

    protected static ?string $slug = 'media-mentions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Newspaper;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 70;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.media_mention.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.media_mention.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof MediaMention ? $record->title : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return MediaMentionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MediaMentionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaMentions::route('/'),
            'create' => CreateMediaMention::route('/create'),
            'edit' => EditMediaMention::route('/{record}/edit'),
        ];
    }
}
