<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\PublicMetric;
use App\Filament\Support\TranslatableFieldset;
use App\Support\PublicSite\IconCatalog;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\SiteImageCatalog;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Fieldset;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Base of every section type's admin form (contract §9.3). A type form lists its fields in components(); every
 * state path starts with `content.` (translatable CMS keys) or `options.` (non-translatable settings), and every href
 * or URL field uses href() or url(), so `javascript:` values never reach a public page.
 */
abstract class SectionForm
{
    /**
     * Raster image types accepted for every Phase 3 image collection (never SVG: script-capable).
     *
     * @var list<string>
     */
    public const array RASTER_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * The type's fields (state paths under `content.` or `options.`).
     *
     * @return array<Component|Field>
     */
    abstract public static function components(): array;

    /**
     * Side-by-side ar/fr/en inputs (Arabic required unless `$required` is false).
     */
    public static function translatable(string $path, string $label, int $maxLength = 255, bool $multiline = false, bool $required = true): Fieldset
    {
        return TranslatableFieldset::make($path, $label, $maxLength, $multiline, $required);
    }

    /**
     * A reorderable, collapsible list; each item is labelled by its first translatable field. Items move by dragging
     * or with the visible Move up / Move down buttons (the single-pointer alternative of WCAG 2.5.7).
     *
     * @param  array<Component|Field>  $schema
     */
    public static function items(string $path, string $label, array $schema, int $min = 0, int $max = 12): Repeater
    {
        return Repeater::make($path)
            ->label($label)
            ->schema($schema)
            ->minItems($min)
            ->maxItems($max)
            ->defaultItems($min)
            ->reorderable()
            ->reorderableWithButtons()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => self::firstText($state));
    }

    /**
     * A multiple upload whose files are put in order by dragging them or, as the single-pointer alternative of WCAG
     * 2.5.7 (file lists have no move buttons), with the "Change order" action. The order is saved with the section.
     */
    public static function orderedFiles(SpatieMediaLibraryFileUpload $upload): SpatieMediaLibraryFileUpload
    {
        return $upload
            ->reorderable()
            ->hintAction(self::fileOrderAction());
    }

    /**
     * "Change order": a modal lists the files of the upload in their current order with Move up / Move down buttons,
     * then applies the new order to the field (saved with the form, like a drag).
     */
    public static function fileOrderAction(): Action
    {
        return Action::make('orderFiles')
            ->label(__('website.file_order.action'))
            ->icon(Heroicon::OutlinedArrowsUpDown)
            ->visible(fn (SpatieMediaLibraryFileUpload $component): bool => ! $component->isDisabled()
                && $component->isReorderable()
                && count(self::fileNames($component)) > 1)
            ->modalHeading(__('website.file_order.heading'))
            ->modalDescription(__('website.file_order.description'))
            ->modalSubmitActionLabel(__('website.file_order.submit'))
            ->fillForm(fn (SpatieMediaLibraryFileUpload $component): array => [
                'files' => array_map(
                    fn (string $key, string $name): array => ['key' => $key, 'name' => $name],
                    array_keys(self::fileNames($component)),
                    self::fileNames($component),
                ),
            ])
            ->schema([
                Repeater::make('files')
                    ->label(__('website.file_order.files'))
                    ->schema([
                        Hidden::make('key'),
                        Hidden::make('name'),
                    ])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable()
                    ->reorderableWithButtons()
                    ->itemLabel(fn (array $state): ?string => is_string($state['name'] ?? null) ? $state['name'] : null),
            ])
            ->action(function (array $data, SpatieMediaLibraryFileUpload $component): void {
                $rawState = $component->getRawState();

                $component->rawState(self::orderedFileState(is_array($rawState) ? $rawState : [], is_array($data['files'] ?? null) ? $data['files'] : []));
                $component->callAfterStateUpdated();
            })
            ->successNotificationTitle(__('website.file_order.applied'));
    }

    /**
     * The upload's files in the submitted order (`[{key}, …]`). Keys the field does not hold are ignored; files left
     * out of the submission keep their relative order after the others.
     *
     * @param  array<array-key, mixed>  $rawState
     * @param  array<array-key, mixed>  $items
     * @return array<array-key, mixed>
     */
    public static function orderedFileState(array $rawState, array $items): array
    {
        $positions = [];

        foreach (array_values($items) as $item) {
            $key = is_array($item) ? ($item['key'] ?? null) : null;

            if ((is_string($key) || is_int($key)) && array_key_exists($key, $rawState) && ! array_key_exists((string) $key, $positions)) {
                $positions[(string) $key] = count($positions);
            }
        }

        return collect($rawState)
            ->sortBy(fn (mixed $file, int|string $key): int => $positions[(string) $key] ?? PHP_INT_MAX)
            ->all();
    }

    /**
     * Display names of the upload's files by state key, in the field's order: the stored file name of a saved file,
     * the client name of a file uploaded in this form.
     *
     * @return array<string, string>
     */
    protected static function fileNames(SpatieMediaLibraryFileUpload $component): array
    {
        $rawState = $component->getRawState();
        $record = $component->getRecord();
        $media = $record instanceof HasMedia
            ? $record->getMedia($component->getCollection() ?? 'default')->keyBy(fn (Media $media): string => strtolower((string) $media->uuid))
            : collect();
        $names = [];

        foreach (is_array($rawState) ? $rawState : [] as $key => $file) {
            $names[(string) $key] = match (true) {
                $file instanceof TemporaryUploadedFile => $file->getClientOriginalName(),
                is_string($file) => (string) ($media->get(strtolower($file))->file_name ?? $file),
                default => (string) $key,
            };
        }

        return $names;
    }

    public static function icon(string $path): Select
    {
        return Select::make($path)
            ->label(__('website.fields.icon'))
            ->options(IconCatalog::options())
            ->in(IconCatalog::NAMES)
            ->searchable()
            ->native(false);
    }

    public static function siteImage(string $path): Select
    {
        $keys = SiteImageCatalog::keys();

        return Select::make($path)
            ->label(__('website.fields.site_image'))
            ->options(array_combine($keys, $keys))
            ->in($keys)
            ->searchable()
            ->native(false);
    }

    public static function metrics(string $path): CheckboxList
    {
        $options = [];

        foreach (PublicMetric::cases() as $metric) {
            $options[$metric->value] = (string) $metric->getLabel();
        }

        return CheckboxList::make($path)
            ->label(__('website.fields.metrics'))
            ->options($options)
            ->columns(2);
    }

    /**
     * An upload into a media collection of the section record. SVG is refused even when passed in `$mimes`; files
     * that cannot be re-encoded (video, PDF) carry the metadata hint.
     *
     * @param  list<string>  $mimes
     */
    public static function media(string $collection, array $mimes, int $maxKb, bool $multiple = false): SpatieMediaLibraryFileUpload
    {
        $mimes = array_values(array_filter($mimes, fn (string $mime): bool => ! str_contains(strtolower($mime), 'svg')));

        $upload = SpatieMediaLibraryFileUpload::make($collection)
            ->label(__('website.fields.media.'.$collection))
            ->collection($collection)
            ->acceptedFileTypes($mimes)
            ->maxSize($maxKb)
            ->multiple($multiple);

        $isImage = $mimes !== [] && array_all($mimes, fn (string $mime): bool => str_starts_with($mime, 'image/'));

        return $isImage ? $upload : $upload->hint(__('website.hints.media_metadata'));
    }

    /**
     * An image upload (the raster types of the image rule; AVIF only when the image driver can read it).
     */
    public static function image(string $collection, int $maxKb, bool $multiple = false): SpatieMediaLibraryFileUpload
    {
        $mimes = self::RASTER_MIME_TYPES;

        if (function_exists('imagecreatefromavif')) {
            $mimes[] = 'image/avif';
        }

        // Not ->image(): it would widen the accepted types to image/*, SVG included.
        return self::media($collection, $mimes, $maxKb, $multiple);
    }

    /**
     * A link field: a site-relative path (`/register`), an anchor (`#apply`) or an absolute http(s) URL.
     */
    public static function href(string $path, string $label): TextInput
    {
        return TextInput::make($path)
            ->label($label)
            ->maxLength(500)
            ->rules([
                fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value !== null && $value !== '' && SafeUrl::from(is_string($value) ? $value : null) === null) {
                        $fail(__('website.errors.unsafe_url'));
                    }
                },
            ]);
    }

    /**
     * An absolute http(s) URL, optionally limited to some hosts (e.g. YouTube).
     *
     * @param  list<string>  $hosts
     */
    public static function url(string $path, string $label, array $hosts = []): TextInput
    {
        $input = TextInput::make($path)
            ->label($label)
            ->maxLength(500)
            ->rules(['url:http,https']);

        if ($hosts === []) {
            return $input;
        }

        $hosts = array_map(strtolower(...), $hosts);

        return $input->rules([
            fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($hosts): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                $host = strtolower((string) parse_url($value, PHP_URL_HOST));

                if (! in_array($host, $hosts, true)) {
                    $fail(__('website.errors.host_not_allowed', ['hosts' => implode(', ', $hosts)]));
                }
            },
        ]);
    }

    /**
     * The first filled text of an item (its Arabic translation first), for repeater item labels.
     *
     * @param  array<array-key, mixed>  $state
     */
    protected static function firstText(array $state): ?string
    {
        foreach ($state as $value) {
            if (! is_array($value)) {
                continue;
            }

            foreach (['ar', 'fr', 'en'] as $locale) {
                if (is_string($value[$locale] ?? null) && trim($value[$locale]) !== '') {
                    return $value[$locale];
                }
            }
        }

        return null;
    }
}
