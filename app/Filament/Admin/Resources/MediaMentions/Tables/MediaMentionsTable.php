<?php

namespace App\Filament\Admin\Resources\MediaMentions\Tables;

use App\Enums\MediaMentionKind;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\MediaMention;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Media mentions in the public order: latest first (undated last).
 */
class MediaMentionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort(fn (Builder $query): Builder => self::publicOrder($query))
            ->columns([
                ImageColumn::make('outlet_logo')
                    ->label(__('models.attributes.outlet_logo'))
                    ->state(fn (MediaMention $record): ?string => self::logoUrl($record))
                    ->imageHeight(36)
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->description(fn (MediaMention $record): string => (string) $record->outlet)
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['title', 'outlet'], $search))
                    ->wrap(),
                TextColumn::make('kind')
                    ->label(__('models.attributes.kind'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('published_on')
                    ->label(__('models.attributes.published_on'))
                    ->isoDate('LL')
                    ->placeholder(__('site-content.media_mentions.fields.undated'))
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label(__('models.attributes.is_published'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                IconColumn::make('url')
                    ->label(__('models.attributes.url'))
                    ->state(fn (MediaMention $record): bool => filled($record->url))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label(__('models.attributes.kind'))
                    ->options(MediaMentionKind::class),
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
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading(__('site-content.media_mentions.empty_state.heading'))
            ->emptyStateDescription(__('site-content.media_mentions.empty_state.description'));
    }

    /**
     * @param  Builder<MediaMention>  $query
     * @return Builder<MediaMention>
     */
    protected static function publicOrder(Builder $query): Builder
    {
        return $query->latestFirst();
    }

    protected static function logoUrl(MediaMention $record): ?string
    {
        $media = $record->getFirstMedia(MediaMention::OUTLET_LOGO_COLLECTION);

        return $media !== null && $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : null;
    }
}
