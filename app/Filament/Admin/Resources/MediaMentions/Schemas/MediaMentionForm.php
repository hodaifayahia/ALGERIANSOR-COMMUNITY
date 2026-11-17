<?php

namespace App\Filament\Admin\Resources\MediaMentions\Schemas;

use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\MediaMention;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A media mention: kind, date, language and link of the piece, publication and order; outlet name and headline per
 * language (Arabic required); the outlet logo (JPEG, PNG or WebP, never SVG; the original stays private and only
 * re-encoded copies without metadata are public).
 */
class MediaMentionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('site-content.media_mentions.sections.piece'))
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->schema([
                        Select::make('kind')
                            ->label(__('models.attributes.kind'))
                            ->options(MediaMentionKind::class)
                            ->enum(MediaMentionKind::class)
                            ->required()
                            ->native(false),
                        DatePicker::make('published_on')
                            ->label(__('models.attributes.published_on'))
                            ->maxDate(now()->addDay()),
                        Select::make('language')
                            ->label(__('models.attributes.language'))
                            ->helperText(__('site-content.media_mentions.fields.language_help'))
                            ->options(self::languageOptions())
                            ->in(Locale::values())
                            ->native(false),
                        TextInput::make('url')
                            ->label(__('models.attributes.url'))
                            ->helperText(__('site-content.media_mentions.fields.url_help'))
                            ->url()
                            ->rule('url:http,https')
                            ->maxLength(500)
                            ->placeholder('https://')
                            ->extraInputAttributes(['dir' => 'ltr'])
                            ->columnSpan(['sm' => 2]),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_published')
                            ->label(__('models.attributes.is_published'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('site-content.media_mentions.sections.translations'))
                    ->description(__('site-content.common.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('outlet')
                                ->label(__('models.attributes.outlet'))
                                ->required($isRequired)
                                ->maxLength(150),
                            TextInput::make('title')
                                ->label(__('models.attributes.title'))
                                ->required($isRequired)
                                ->maxLength(255),
                        ]),
                    ]),
                Section::make(__('site-content.media_mentions.sections.logo'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('outlet_logo')
                            ->label(__('models.attributes.outlet_logo'))
                            ->helperText(__('site-content.common.image_help', [
                                'size' => (string) round(self::maxKilobytes() / 1024, 1),
                            ]))
                            ->collection(MediaMention::OUTLET_LOGO_COLLECTION)
                            ->conversion('thumb')
                            ->acceptedFileTypes(MediaMention::publicImageMimeTypes())
                            ->maxSize(self::maxKilobytes()),
                    ]),
            ]);
    }

    public static function maxKilobytes(): int
    {
        return (int) config('asr.uploads.photo_max_kb');
    }

    /**
     * @return array<string, string>
     */
    public static function languageOptions(): array
    {
        $options = [];

        foreach (Locale::cases() as $locale) {
            $options[$locale->value] = $locale->getLabel();
        }

        return $options;
    }
}
