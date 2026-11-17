<?php

namespace App\Filament\Admin\Resources\FaqItems\Schemas;

use App\Enums\FaqCategory;
use App\Filament\Admin\Resources\Support\Translations;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A question of the FAQ: category, publication and order, then the question and its answer per language (Arabic
 * required). Answers accept limited Markdown, rendered on the public site without raw HTML (SafeMarkdown).
 */
class FaqItemForm
{
    public const int QUESTION_MAX = 255;

    public const int ANSWER_MAX = 5000;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('site-content.faq.sections.classification'))
                    ->icon(Heroicon::OutlinedTag)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        Select::make('category')
                            ->label(__('models.attributes.category'))
                            ->options(FaqCategory::class)
                            ->enum(FaqCategory::class)
                            ->required()
                            ->native(false),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->helperText(__('site-content.common.sort_order_help'))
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
                Section::make(__('site-content.faq.sections.translations'))
                    ->description(__('site-content.common.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('question')
                                ->label(__('models.attributes.question'))
                                ->required($isRequired)
                                ->maxLength(self::QUESTION_MAX),
                            Textarea::make('answer')
                                ->label(__('models.attributes.answer'))
                                ->helperText(__('site-content.common.markdown_help'))
                                ->required($isRequired)
                                ->rows(6)
                                ->maxLength(self::ANSWER_MAX),
                        ]),
                    ]),
            ]);
    }
}
