<?php

namespace App\Filament\Admin\Resources\Causes;

use App\Filament\Admin\Resources\Causes\Pages\CreateCause;
use App\Filament\Admin\Resources\Causes\Pages\EditCause;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Causes\Schemas\CauseForm;
use App\Filament\Admin\Resources\Causes\Tables\CausesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\Cause;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * SDG-style causes members pick as interests (reused by initiatives later): colour, SDG number, icon,
 * translatable names (Arabic required). Authorized by CausePolicy.
 */
class CauseResource extends Resource
{
    protected static ?string $model = Cause::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Heart;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Members;

    protected static ?int $navigationSort = 40;

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.cause.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.cause.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof Cause ? $record->name : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return CauseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CausesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCauses::route('/'),
            'create' => CreateCause::route('/create'),
            'edit' => EditCause::route('/{record}/edit'),
        ];
    }
}
