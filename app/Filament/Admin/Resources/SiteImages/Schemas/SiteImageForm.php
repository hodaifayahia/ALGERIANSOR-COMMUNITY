<?php

namespace App\Filament\Admin\Resources\SiteImages\Schemas;

use App\Enums\Locale;
use App\Models\SiteImage;
use App\Support\PublicSite\SiteImageCatalog;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Edit form of a site image: the catalogue key, the default artwork, the upload (raster only: JPEG, PNG, WebP, AVIF
 * when supported; never SVG) and the alternative text side by side in Arabic, French and English (Arabic required
 * once an image is uploaded; empty translations fall back to Arabic).
 */
class SiteImageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('site-content.site_images.sections.image'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->columns(['default' => 1, 'lg' => 2])
                    ->schema([
                        TextEntry::make('key')
                            ->label(__('site-content.site_images.fields.key'))
                            ->state(fn (?SiteImage $record): ?string => $record?->key)
                            ->helperText(fn (?SiteImage $record): ?string => self::dimensionsHint($record))
                            ->extraAttributes(['dir' => 'ltr']),
                        ImageEntry::make('default_artwork')
                            ->label(__('site-content.site_images.fields.default'))
                            ->state(fn (?SiteImage $record): ?string => self::defaultUrl($record))
                            ->imageHeight(96),
                        SpatieMediaLibraryFileUpload::make('image')
                            ->label(__('site-content.site_images.fields.image'))
                            ->helperText(fn (?SiteImage $record): string => __('site-content.site_images.fields.image_help', [
                                'size' => (string) round(self::maxKilobytes() / 1024, 1),
                            ]))
                            ->collection(SiteImage::IMAGE_COLLECTION)
                            ->conversion('thumb')
                            ->acceptedFileTypes(SiteImage::publicImageMimeTypes())
                            ->maxSize(self::maxKilobytes())
                            ->columnSpanFull(),
                    ]),
                Section::make(__('site-content.site_images.sections.alt'))
                    ->description(__('site-content.site_images.fields.alt_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        self::altFields(),
                    ]),
            ]);
    }

    /**
     * `alt.ar`, `alt.fr`, `alt.en` side by side; Arabic is required when an image is uploaded.
     */
    public static function altFields(): Fieldset
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $inputs[] = TextInput::make("alt.{$locale->value}")
                ->label($locale->getLabel())
                ->validationAttribute(__('site-content.site_images.fields.alt_attribute', ['locale' => $locale->getLabel()]))
                ->maxLength(255)
                ->required(fn (Get $get): bool => $locale === Locale::Ar && filled($get('image')))
                ->extraInputAttributes(['dir' => $locale->direction(), 'lang' => $locale->value]);
        }

        return Fieldset::make(__('site-content.site_images.fields.alt'))
            ->columns(['default' => 1, 'lg' => 3])
            ->schema($inputs);
    }

    public static function maxKilobytes(): int
    {
        return (int) config('asr.uploads.site_image_max_kb');
    }

    /**
     * The default artwork of the record's catalogue key (public asset), or null for an unknown key.
     */
    public static function defaultUrl(?SiteImage $record): ?string
    {
        $entry = $record === null ? null : (SiteImageCatalog::entries()[$record->key] ?? null);

        return $entry === null ? null : asset(ltrim($entry['default'], '/'));
    }

    /**
     * The admin preview: the upload's thumbnail when generated, else the default artwork.
     */
    public static function previewUrl(SiteImage $record): ?string
    {
        $media = $record->getFirstMedia(SiteImage::IMAGE_COLLECTION);

        if ($media !== null && $media->hasGeneratedConversion('thumb')) {
            return $media->getUrl('thumb');
        }

        return self::defaultUrl($record);
    }

    public static function dimensionsHint(?SiteImage $record): ?string
    {
        $entry = $record === null ? null : (SiteImageCatalog::entries()[$record->key] ?? null);

        return $entry === null ? null : __('site-content.site_images.fields.dimensions', [
            'width' => (string) $entry['width'],
            'height' => (string) $entry['height'],
        ]);
    }
}
