<?php

namespace App\Filament\Admin\Resources\AppReleases\Tables;

use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Models\AppRelease;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

/**
 * App releases, newest version first, with their status, publication date, downloads, size and checksum.
 */
final class AppReleasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('version_code', 'desc')
            ->columns([
                TextColumn::make('version_name')
                    ->label(__('pages.app_releases.fields.version_name'))
                    ->description(fn (AppRelease $record): string => __('pages.app_releases.fields.code_short', ['code' => $record->version_code]))
                    ->weight(FontWeight::Medium)
                    ->searchable(),
                TextColumn::make('status')
                    ->label(__('pages.app_releases.fields.status'))
                    ->badge(),
                TextColumn::make('published_at')
                    ->label(__('pages.app_releases.fields.published_at'))
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('download_count')
                    ->label(__('pages.app_releases.fields.download_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('size_bytes')
                    ->label(__('pages.app_releases.fields.size_bytes'))
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? Number::fileSize($state, precision: 1) : '—')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('sha256')
                    ->label(__('pages.app_releases.fields.sha256'))
                    ->limit(12)
                    ->fontFamily('mono')
                    ->copyable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                AppReleaseResource::publishAction(),
                AppReleaseResource::withdrawAction(),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
