<?php

namespace App\Filament\Admin\Resources\News\Tables;

use App\Enums\NewsCategory;
use App\Filament\Admin\Resources\News\Actions\NewsPostActions;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\NewsPost;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * News articles, newest publication first (drafts last): cover, title, category, status (draft, scheduled,
 * published), featured flag and publication date; filters by category, status, featured and trashed.
 */
class NewsPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByRaw('published_at is null desc')->orderByDesc('published_at')->orderByDesc('id'))
            ->columns([
                ImageColumn::make('cover')
                    ->label(__('models.attributes.cover'))
                    ->state(fn (NewsPost $record): ?string => $record->coverUrl())
                    ->imageHeight(40)
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->description(fn (NewsPost $record): string => $record->slug)
                    ->weight(FontWeight::Medium)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['title'], $search))
                    ->wrap(),
                TextColumn::make('category')
                    ->label(__('models.attributes.category'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('news.status.label'))
                    ->state(fn (NewsPost $record): string => self::status($record))
                    ->formatStateUsing(fn (string $state): string => __('news.status.'.$state))
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'scheduled' => 'info',
                        default => 'gray',
                    })
                    ->badge(),
                IconColumn::make('is_featured')
                    ->label(__('models.attributes.is_featured'))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                TextColumn::make('published_at')
                    ->label(__('models.attributes.published_at'))
                    ->dateTime()
                    ->placeholder(__('news.status.draft'))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('models.attributes.category'))
                    ->options(NewsCategory::class),
                SelectFilter::make('status')
                    ->label(__('news.status.label'))
                    ->options([
                        'draft' => __('news.status.draft'),
                        'scheduled' => __('news.status.scheduled'),
                        'published' => __('news.status.published'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'draft' => $query->whereNull('published_at'),
                        'scheduled' => $query->where('published_at', '>', now()),
                        'published' => $query->where('published_at', '<=', now()),
                        default => $query,
                    }),
                TernaryFilter::make('is_featured')
                    ->label(__('models.attributes.is_featured')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    NewsPostActions::publish(),
                    NewsPostActions::unpublish(),
                    NewsPostActions::viewOnSite(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedNewspaper)
            ->emptyStateHeading(__('news.public.empty'));
    }

    public static function status(NewsPost $post): string
    {
        return match (true) {
            $post->published_at === null => 'draft',
            $post->published_at->isFuture() => 'scheduled',
            default => 'published',
        };
    }
}
