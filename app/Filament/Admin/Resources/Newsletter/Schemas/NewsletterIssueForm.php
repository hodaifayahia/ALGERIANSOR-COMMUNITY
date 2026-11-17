<?php

namespace App\Filament\Admin\Resources\Newsletter\Schemas;

use App\Enums\Locale;
use App\Rules\RichTextMaxLength;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A newsletter issue draft (Phase 8 contract §8.2, ADR P8-G): subject, target language (one issue = one locale) and
 * the body (rich text, limited toolbar, no attachments; sanitized by the pages before saving).
 */
class NewsletterIssueForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('newsletter.form.sections.compose'))
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextInput::make('subject')
                            ->label(__('models.attributes.subject'))
                            ->required()
                            ->maxLength((int) config('asr.newsletter.subject_max', 200))
                            ->columnSpan(['sm' => 2]),
                        Select::make('locale')
                            ->label(__('models.attributes.locale'))
                            ->helperText(__('newsletter.form.locale_help'))
                            ->options(Locale::class)
                            ->enum(Locale::class)
                            ->default(Locale::Ar)
                            ->required()
                            ->native(false),
                        RichEditor::make('body')
                            ->label(__('models.attributes.body'))
                            ->required()
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link'],
                                ['h2', 'h3'],
                                ['blockquote', 'bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ])
                            ->fileAttachments(false)
                            ->rule(new RichTextMaxLength((int) config('asr.newsletter.body_max', 100000)))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
