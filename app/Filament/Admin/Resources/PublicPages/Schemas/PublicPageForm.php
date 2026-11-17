<?php

namespace App\Filament\Admin\Resources\PublicPages\Schemas;

use App\Enums\Locale;
use App\Filament\Admin\Resources\PublicPages\Sections\SectionForm;
use App\Models\PublicPage;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * SEO metadata of a public page (contract §5.1, §9.2): title and description per locale side by side (each locale's
 * own text is used, never another locale's, to avoid duplicate content across the hreflang set), the Open Graph image
 * (raster only, original private, re-encoded public conversions incl. the 1200×630 `og` JPEG) and the indexing switch.
 */
final class PublicPageForm
{
    public const int TITLE_MAX = 70;

    public const int DESCRIPTION_MAX = 160;

    public static function configure(Schema $schema): Schema
    {
        $mimes = SectionForm::RASTER_MIME_TYPES;

        if (function_exists('imagecreatefromavif')) {
            $mimes[] = 'image/avif';
        }

        return $schema->components([
            Section::make(__('pages.resource.sections.seo.heading'))
                ->description(__('pages.resource.sections.seo.description'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->key('seo', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    SectionForm::translatable('meta_title', __('pages.resource.fields.meta_title'), self::TITLE_MAX),
                    SectionForm::translatable('meta_description', __('pages.resource.fields.meta_description'), self::DESCRIPTION_MAX, multiline: true, required: false),
                    Toggle::make('is_indexable')
                        ->label(__('pages.resource.fields.is_indexable'))
                        ->helperText(__('pages.resource.hints.is_indexable')),
                    SpatieMediaLibraryFileUpload::make(PublicPage::OG_IMAGE_COLLECTION)
                        ->label(__('pages.resource.fields.og_image'))
                        ->helperText(__('pages.resource.hints.og_image'))
                        ->collection(PublicPage::OG_IMAGE_COLLECTION)
                        ->acceptedFileTypes($mimes)
                        ->maxSize((int) config('asr.uploads.site_image_max_kb', 5120))
                        ->conversion('thumb'),
                ]),
        ]);
    }

    /**
     * A translatable value as saved: every locale, trimmed, blank as null. Spatie's setTranslations() only writes the
     * locales it is given, so a cleared locale must be passed as null to be removed (null translations are not read).
     *
     * @return array<string, string|null>
     */
    public static function translations(mixed $value): array
    {
        $translations = [];

        foreach (Locale::cases() as $locale) {
            $text = is_array($value) ? ($value[$locale->value] ?? null) : null;
            $translations[$locale->value] = is_string($text) && trim($text) !== '' ? trim($text) : null;
        }

        return $translations;
    }
}
