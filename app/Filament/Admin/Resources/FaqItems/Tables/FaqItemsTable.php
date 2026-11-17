<?php

namespace App\Filament\Admin\Resources\FaqItems\Tables;

use App\Enums\FaqCategory;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\FaqItem;
use App\Support\PublicSite\ContentVersion;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * FAQ questions in the public order (category, then order within the category). Drag and drop reorders them; filter
 * a category first to reorder within it. Reordering writes `sort_order` without model events, so it bumps the public
 * content version itself.
 */
class FaqItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => self::publicOrder($query))
            ->reorderable('sort_order')
            ->afterReordering(function (): void {
                ContentVersion::bump();
            })
            ->columns([
                TextColumn::make('question')
                    ->label(__('models.attributes.question'))
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['question', 'answer'], $search))
                    ->wrap(),
                TextColumn::make('category')
                    ->label(__('models.attributes.category'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label(__('models.attributes.is_published'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                TextColumn::make('sort_order')
                    ->label(__('models.attributes.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('models.attributes.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('models.attributes.category'))
                    ->options(FaqCategory::class),
                TernaryFilter::make('is_published')
                    ->label(__('models.attributes.is_published')),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedQuestionMarkCircle)
            ->emptyStateHeading(__('site-content.faq.empty_state.heading'))
            ->emptyStateDescription(__('site-content.faq.empty_state.description'));
    }

    /**
     * @param  Builder<FaqItem>  $query
     * @return Builder<FaqItem>
     */
    protected static function publicOrder(Builder $query): Builder
    {
        return $query->ordered();
    }
}
