<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Settings\CommunitySettings;
use BackedEnum;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Community moderation settings (Phase 4 contract §8.3, ADR P4-G/P4-H): the Arabic and French banned-word lists and
 * the automatic hide threshold. Platform-level: national administrators only (`View:ManageCommunitySettings`).
 * Owner: p4-moderation.
 *
 * Lists are trimmed and deduplicated before saving (at most 200 entries of at most 60 characters each); the filter
 * itself normalises case, diacritics and Arabic letter forms, so variants need not be listed.
 */
class ManageCommunitySettings extends AsrSettingsPage
{
    public const int MAX_WORDS = 200;

    public const int MAX_WORD_LENGTH = 60;

    protected static string $settings = CommunitySettings::class;

    protected static ?string $slug = 'settings/community';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 60;

    protected static function pageKey(): string
    {
        return 'community';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('moderation.settings.sections.words.heading'))
                ->description(__('moderation.settings.sections.words.description'))
                ->icon(Heroicon::OutlinedNoSymbol)
                ->key('words', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->wordsInput('banned_words_ar')->extraInputAttributes(['dir' => 'rtl']),
                    $this->wordsInput('banned_words_fr')->extraInputAttributes(['dir' => 'ltr']),
                ]),

            Section::make(__('moderation.settings.sections.reports.heading'))
                ->description(__('moderation.settings.sections.reports.description'))
                ->icon(Heroicon::OutlinedFlag)
                ->key('reports', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('auto_hide_threshold')
                        ->label(__('moderation.settings.fields.auto_hide_threshold.label'))
                        ->helperText(__('moderation.settings.fields.auto_hide_threshold.helper'))
                        ->integer()
                        ->required()
                        ->minValue(2)
                        ->maxValue(20),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        foreach (['banned_words_ar', 'banned_words_fr'] as $property) {
            $data[$property] = self::normalizeWords($data[$property] ?? []);
        }

        $data['auto_hide_threshold'] = (int) ($data['auto_hide_threshold'] ?? 3);

        return $data;
    }

    /**
     * Trimmed, inner whitespace collapsed, blanks dropped, duplicates removed (case-insensitive), order kept.
     *
     * @return list<string>
     */
    public static function normalizeWords(mixed $words): array
    {
        $normalized = [];

        foreach (is_array($words) ? $words : [] as $word) {
            if (! is_string($word)) {
                continue;
            }

            $word = trim((string) preg_replace('/\s+/u', ' ', $word));

            if ($word === '') {
                continue;
            }

            $normalized[mb_strtolower($word)] ??= $word;
        }

        return array_values($normalized);
    }

    private function wordsInput(string $name): TagsInput
    {
        return TagsInput::make($name)
            ->label(__("moderation.settings.fields.{$name}.label"))
            ->helperText(__("moderation.settings.fields.{$name}.helper"))
            ->placeholder(__('moderation.settings.fields.placeholder'))
            ->splitKeys(['Enter', ','])
            ->rules(['array', 'max:'.self::MAX_WORDS])
            ->nestedRecursiveRules(['string', 'max:'.self::MAX_WORD_LENGTH]);
    }
}
