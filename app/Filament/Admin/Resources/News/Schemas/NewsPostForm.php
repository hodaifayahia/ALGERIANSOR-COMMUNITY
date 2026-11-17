<?php

namespace App\Filament\Admin\Resources\News\Schemas;

use App\Enums\NewsCategory;
use App\Filament\Admin\Resources\Support\Translations;
use App\Models\NewsPost;
use App\Rules\RichTextMaxLength;
use App\Support\News\NewsService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A news article (Phase 8 contract §8.2, ADR P8-F): title, excerpt and body per language (Arabic required, rich text
 * with a limited toolbar and no attachments; sanitized by NewsService on save); one ASCII slug (unique including
 * trashed articles, generated when empty), category, publication date (empty = draft, future = scheduled), featured
 * flag; cover image on the public disk.
 */
class NewsPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('news.form.sections.content'))
                    ->description(__('news.form.content_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('title')
                                ->label(__('models.attributes.title'))
                                ->required($isRequired)
                                ->maxLength((int) config('asr.news.title_max', 200)),
                            Textarea::make('excerpt')
                                ->label(__('models.attributes.excerpt'))
                                ->rows(2)
                                ->maxLength((int) config('asr.news.excerpt_max', 500)),
                            RichEditor::make('body')
                                ->label(__('models.attributes.body'))
                                ->required($isRequired)
                                ->toolbarButtons([
                                    ['bold', 'italic', 'underline', 'strike', 'link'],
                                    ['h2', 'h3'],
                                    ['blockquote', 'bulletList', 'orderedList'],
                                    ['undo', 'redo'],
                                ])
                                ->fileAttachments(false)
                                ->rule(new RichTextMaxLength((int) config('asr.news.body_max', 50000))),
                        ]),
                    ]),
                Section::make(__('news.form.sections.publication'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('slug')
                            ->label(__('models.attributes.slug'))
                            ->helperText(__('news.form.slug_help'))
                            ->maxLength((int) config('asr.news.slug_max', 160))
                            ->regex(NewsService::SLUG_PATTERN)
                            ->validationMessages(['regex' => __('news.errors.slug_invalid')])
                            ->unique(NewsPost::class, 'slug', ignoreRecord: true)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Select::make('category')
                            ->label(__('models.attributes.category'))
                            ->options(NewsCategory::class)
                            ->enum(NewsCategory::class)
                            ->default(NewsCategory::Announcement)
                            ->required()
                            ->native(false),
                        DateTimePicker::make('published_at')
                            ->label(__('models.attributes.published_at'))
                            ->helperText(__('news.form.published_at_help'))
                            ->seconds(false),
                        Toggle::make('is_featured')
                            ->label(__('models.attributes.is_featured'))
                            ->default(false)
                            ->inline(false),
                    ]),
                Section::make(__('news.form.sections.cover'))
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('cover')
                            ->label(__('models.attributes.cover'))
                            ->helperText(__('news.form.cover_help', [
                                'size' => (string) round(self::maxKilobytes() / 1024, 1),
                            ]))
                            ->collection(NewsPost::COVER_COLLECTION)
                            ->disk('public')
                            ->visibility('public')
                            ->conversion('card')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(self::maxKilobytes()),
                    ]),
            ]);
    }

    public static function maxKilobytes(): int
    {
        return (int) config('asr.uploads.photo_max_kb');
    }
}
