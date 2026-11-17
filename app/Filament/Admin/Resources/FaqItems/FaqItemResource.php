<?php

namespace App\Filament\Admin\Resources\FaqItems;

use App\Filament\Admin\Resources\FaqItems\Pages\CreateFaqItem;
use App\Filament\Admin\Resources\FaqItems\Pages\EditFaqItem;
use App\Filament\Admin\Resources\FaqItems\Pages\ListFaqItems;
use App\Filament\Admin\Resources\FaqItems\Schemas\FaqItemForm;
use App\Filament\Admin\Resources\FaqItems\Tables\FaqItemsTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\FaqItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Frequently asked questions of the public site (contract §9.2, owner decision 0.3.6): question and answer in Arabic
 * (required), French and English, a category deciding where each question appears, and the order within its category.
 * Authorized by FaqItemPolicy (website permission group, national-only content).
 */
class FaqItemResource extends Resource
{
    protected static ?string $model = FaqItem::class;

    protected static ?string $slug = 'faq';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::QuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Website;

    protected static ?int $navigationSort = 40;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.faq_item.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.faq_item.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof FaqItem ? $record->question : parent::getRecordTitle($record);
    }

    public static function form(Schema $schema): Schema
    {
        return FaqItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FaqItemsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFaqItems::route('/'),
            'create' => CreateFaqItem::route('/create'),
            'edit' => EditFaqItem::route('/{record}/edit'),
        ];
    }
}
