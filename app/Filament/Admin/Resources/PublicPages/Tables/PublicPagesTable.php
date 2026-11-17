<?php

namespace App\Filament\Admin\Resources\PublicPages\Tables;

use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use App\Models\PublicPage;
use App\Support\PublicSite\LocalizedUrl;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The public pages in site order (seed order), with their number of sections and visible sections.
 */
final class PublicPagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount([
                'sections',
                'sections as visible_sections_count' => fn (Builder $sections): Builder => $sections->where('is_visible', true),
            ]))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('id'))
            ->paginated(false)
            ->columns([
                TextColumn::make('key')
                    ->label(__('pages.resource.columns.page'))
                    ->formatStateUsing(fn (PublicPage $record): string => (string) $record->key->getLabel())
                    ->description(fn (PublicPage $record): string => (string) parse_url(LocalizedUrl::page($record->key), PHP_URL_PATH))
                    ->weight(FontWeight::Medium),
                TextColumn::make('meta_title')
                    ->label(__('pages.resource.fields.meta_title'))
                    ->limit(60)
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('visible_sections_count')
                    ->label(__('pages.resource.columns.sections'))
                    ->formatStateUsing(fn (PublicPage $record): string => __('pages.resource.columns.sections_count', [
                        'visible' => (int) $record->getAttribute('visible_sections_count'),
                        'total' => (int) $record->getAttribute('sections_count'),
                    ])),
                IconColumn::make('is_indexable')
                    ->label(__('pages.resource.columns.indexable'))
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label(__('pages.resource.columns.updated_at'))
                    ->since()
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')
                    ->label(__('pages.resource.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->authorize(fn (PublicPage $record): bool => PublicPageResource::canEdit($record))
                    ->url(fn (PublicPage $record): string => PublicPageResource::getUrl('preview', ['record' => $record])),
            ]);
    }
}
