<?php

namespace App\Filament\Admin\Resources\Agreements\Schemas;

use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Agreement;
use App\Support\PublicSite\LocalizedValue;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * The agreement view (Phase 8 contract §8.2): details, texts per language, parties, commitments and signatories in the
 * current language, the signed PDF through the authorised download route, and the responsible persons only for holders
 * of `Update:Agreement` (AgreementPolicy::viewResponsiblePersons). Shared with the partner page (without them).
 */
class AgreementInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('agreements.sections.details'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(['default' => 1, 'md' => 3])
                    ->schema([
                        TextEntry::make('status')->label(__('agreements.fields.status'))->badge(),
                        TextEntry::make('type')->label(__('agreements.fields.type'))->badge()->placeholder('—'),
                        IconEntry::make('is_primary')->label(__('agreements.fields.is_primary'))->boolean(),
                        TextEntry::make('organization.name')->label(__('agreements.fields.organization'))->placeholder('—'),
                        TextEntry::make('institution.name')->label(__('agreements.fields.institution'))->placeholder('—'),
                        TextEntry::make('reference')->label(__('agreements.fields.reference'))->placeholder('—'),
                        TextEntry::make('signed_at')->label(__('agreements.fields.signed_at'))->isoDate('LL')->placeholder('—'),
                        TextEntry::make('start_date')->label(__('agreements.fields.start_date'))->isoDate('LL')->placeholder('—'),
                        TextEntry::make('end_date')->label(__('agreements.fields.end_date'))->isoDate('LL')->placeholder('—'),
                    ]),
                Section::make(__('agreements.sections.texts'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->columns(['default' => 1, 'md' => 3])
                    ->collapsible()
                    ->schema([
                        ...Translations::entries('title', __('agreements.fields.title')),
                        ...Translations::entries('objectives', __('agreements.fields.objectives')),
                    ]),
                ...self::details(withInternal: true),
            ]);
    }

    /**
     * Parties, commitments, signatories and the document; responsible persons when `$withInternal` and allowed.
     *
     * @return list<Section>
     */
    public static function details(bool $withInternal): array
    {
        $sections = [
            Section::make(__('agreements.sections.parties'))
                ->icon(Heroicon::OutlinedUserGroup)
                ->schema([
                    TextEntry::make('parties_list')
                        ->label(__('agreements.fields.parties'))
                        ->state(fn (Agreement $record): array => self::lines($record->parties, fn (array $item): ?string => self::join(
                            self::text($item['name'] ?? null),
                            self::text($item['represented_by'] ?? null),
                        )))
                        ->listWithLineBreaks()
                        ->bulleted()
                        ->placeholder('—'),
                    TextEntry::make('commitments_list')
                        ->label(__('agreements.fields.commitments'))
                        ->state(fn (Agreement $record): array => self::lines($record->commitments, fn (array $item): ?string => ($text = self::text($item['text'] ?? null)) === null
                            ? null
                            : $text.' ('.max(0, min(100, (int) ($item['progress'] ?? 0))).'%)'))
                        ->listWithLineBreaks()
                        ->bulleted()
                        ->placeholder('—'),
                    TextEntry::make('signatories_list')
                        ->label(__('agreements.fields.signatories'))
                        ->state(fn (Agreement $record): array => self::lines($record->signatories, fn (array $item): ?string => self::join(
                            self::text($item['name'] ?? null),
                            self::text($item['title'] ?? null),
                        )))
                        ->listWithLineBreaks()
                        ->bulleted()
                        ->placeholder('—'),
                ]),
            Section::make(__('agreements.sections.document'))
                ->icon(Heroicon::OutlinedPaperClip)
                ->schema([
                    TextEntry::make('signed_document')
                        ->hiddenLabel()
                        ->state(fn (Agreement $record): ?HtmlString => self::documentLink($record))
                        ->placeholder(__('agreements.no_document')),
                ]),
        ];

        if ($withInternal) {
            $sections[] = Section::make(__('agreements.sections.internal'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->visible(fn (Agreement $record): bool => auth()->user()?->can('viewResponsiblePersons', $record) ?? false)
                ->schema([
                    TextEntry::make('responsible_persons')
                        ->label(__('agreements.fields.responsible_persons'))
                        ->placeholder('—'),
                ]);
        }

        return $sections;
    }

    public static function documentLink(Agreement $record): ?HtmlString
    {
        $media = $record->getFirstMedia(Agreement::DOCUMENT_COLLECTION);

        if ($media === null) {
            return null;
        }

        return new HtmlString(sprintf(
            '<a href="%s" class="text-primary-600 hover:underline dark:text-primary-400" target="_blank" rel="noopener">%s</a>',
            e(route('agreements.files.show', $media->uuid)),
            e(__('agreements.actions.download').' — '.$media->file_name),
        ));
    }

    /**
     * @param  list<array<string, mixed>>|null  $items
     * @param  callable(array<string, mixed>): ?string  $line
     * @return list<string>
     */
    private static function lines(?array $items, callable $line): array
    {
        $lines = [];

        foreach ($items ?? [] as $item) {
            $text = is_array($item) ? $line($item) : null;

            if ($text !== null) {
                $lines[] = $text;
            }
        }

        return $lines;
    }

    /**
     * A translation (or plain string) in the current language, Arabic as fallback; placeholders kept (admin view).
     */
    private static function text(mixed $value): ?string
    {
        if (is_string($value)) {
            return trim($value) !== '' ? $value : null;
        }

        return LocalizedValue::resolveWithLang($value, app()->getLocale())['text'] ?? null;
    }

    private static function join(?string $main, ?string $detail): ?string
    {
        if ($main === null) {
            return null;
        }

        return $detail === null ? $main : "{$main} — {$detail}";
    }
}
