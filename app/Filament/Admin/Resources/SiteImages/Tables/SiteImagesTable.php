<?php

namespace App\Filament\Admin\Resources\SiteImages\Tables;

use App\Filament\Admin\Resources\SiteImages\Actions\ResetSiteImageAction;
use App\Filament\Admin\Resources\SiteImages\Schemas\SiteImageForm;
use App\Models\SiteImage;
use App\Support\PublicSite\SiteImageCatalog;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Site images grouped by catalogue group (placeholders, hero, app screens, features…), each with a preview of what the
 * public site shows now: the uploaded image's thumbnail, else the default artwork.
 */
class SiteImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('media'))
            ->defaultSort('key')
            ->paginated(false)
            ->groups([self::catalogueGroup()])
            ->defaultGroup(self::catalogueGroup())
            ->groupingSettingsHidden()
            ->columns([
                ImageColumn::make('preview')
                    ->label(__('site-content.site_images.fields.preview'))
                    ->state(fn (SiteImage $record): ?string => SiteImageForm::previewUrl($record))
                    ->imageHeight(48),
                TextColumn::make('key')
                    ->label(__('site-content.site_images.fields.key'))
                    ->description(fn (SiteImage $record): ?string => SiteImageForm::dimensionsHint($record))
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['dir' => 'ltr']),
                TextColumn::make('alt')
                    ->label(__('site-content.site_images.fields.alt'))
                    ->state(fn (SiteImage $record): ?string => self::alt($record))
                    ->placeholder(__('site-content.site_images.fields.no_alt'))
                    ->limit(60)
                    ->wrap(),
                IconColumn::make('customized')
                    ->label(__('site-content.site_images.fields.customized'))
                    ->state(fn (SiteImage $record): bool => $record->hasMedia(SiteImage::IMAGE_COLLECTION))
                    ->boolean()
                    ->falseColor('gray')
                    ->alignCenter(),
                TextColumn::make('updated_at')
                    ->label(__('models.attributes.updated_at'))
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('group')
                    ->label(__('site-content.site_images.fields.group'))
                    ->options(self::groupOptions())
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('key', 'like', $data['value'].'.%')
                        : $query),
                TernaryFilter::make('customized')
                    ->label(__('site-content.site_images.fields.customized'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('media', fn (Builder $media): Builder => $media->where('collection_name', SiteImage::IMAGE_COLLECTION)),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('media', fn (Builder $media): Builder => $media->where('collection_name', SiteImage::IMAGE_COLLECTION)),
                    ),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ResetSiteImageAction::make()->iconButton(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading(__('site-content.site_images.empty_state.heading'))
            ->emptyStateDescription(__('site-content.site_images.empty_state.description'));
    }

    /**
     * Rows are sorted by key, so every catalogue group (the key's prefix) is contiguous.
     */
    public static function catalogueGroup(): Group
    {
        return Group::make('key')
            ->label(__('site-content.site_images.fields.group'))
            ->getKeyFromRecordUsing(fn (SiteImage $record): string => self::groupOf($record))
            ->getTitleFromRecordUsing(fn (SiteImage $record): string => __('site-content.site_images.groups.'.self::groupOf($record)))
            ->collapsible();
    }

    public static function groupOf(SiteImage $record): string
    {
        return SiteImageCatalog::entries()[$record->key]['group'] ?? strtok($record->key, '.');
    }

    /**
     * @return array<string, string>
     */
    public static function groupOptions(): array
    {
        $options = [];

        foreach (SiteImageCatalog::entries() as $entry) {
            $options[$entry['group']] = __('site-content.site_images.groups.'.$entry['group']);
        }

        return $options;
    }

    protected static function alt(SiteImage $record): ?string
    {
        foreach ([app()->getLocale(), 'ar'] as $locale) {
            $text = $record->getTranslation('alt', $locale, false);

            if (is_string($text) && $text !== '') {
                return $text;
            }
        }

        return null;
    }
}
