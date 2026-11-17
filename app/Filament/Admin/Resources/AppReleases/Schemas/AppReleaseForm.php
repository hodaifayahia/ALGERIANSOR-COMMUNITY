<?php

namespace App\Filament\Admin\Resources\AppReleases\Schemas;

use App\Filament\Admin\Resources\AppReleases\Support\ApkArchive;
use App\Filament\Support\TranslatableFieldset;
use App\Models\AppRelease;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * An app release: version name and code, minimum Android version, the APK (private disk, validated as a real APK)
 * and the changelog per locale (limited Markdown, rendered through SafeMarkdown). The size and SHA-256 checksum are
 * computed from the stored file on save and shown read-only.
 */
final class AppReleaseForm
{
    public const string VERSION_NAME_PATTERN = '/^\d+(\.\d+){0,3}([-+][0-9A-Za-z.\-]+)?$/';

    public const string MIN_ANDROID_PATTERN = '/^\d{1,2}(\.\d{1,2})?$/';

    public const int CHANGELOG_MAX = 5000;

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('pages.app_releases.sections.release'))
                ->icon(Heroicon::OutlinedTag)
                ->key('release', isInheritable: false)
                ->columns(['default' => 1, 'md' => 3])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('version_name')
                        ->label(__('pages.app_releases.fields.version_name'))
                        ->helperText(__('pages.app_releases.hints.version_name'))
                        ->required()
                        ->maxLength(30)
                        ->regex(self::VERSION_NAME_PATTERN)
                        ->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('version_code')
                        ->label(__('pages.app_releases.fields.version_code'))
                        ->helperText(__('pages.app_releases.hints.version_code'))
                        ->required()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(2100000000)
                        ->unique(table: AppRelease::class, column: 'version_code', ignoreRecord: true),
                    TextInput::make('min_android')
                        ->label(__('pages.app_releases.fields.min_android'))
                        ->required()
                        ->default('8.0')
                        ->maxLength(10)
                        ->regex(self::MIN_ANDROID_PATTERN)
                        ->extraInputAttributes(['dir' => 'ltr']),
                ]),

            Section::make(__('pages.app_releases.sections.file'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->key('file', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    self::apkUpload(),
                    TextEntry::make('size_bytes')
                        ->label(__('pages.app_releases.fields.size_bytes'))
                        ->state(fn (?AppRelease $record): ?string => $record?->size_bytes !== null ? Number::fileSize($record->size_bytes, precision: 1) : null)
                        ->placeholder('—')
                        ->visibleOn('edit'),
                    TextEntry::make('sha256')
                        ->label(__('pages.app_releases.fields.sha256'))
                        ->placeholder('—')
                        ->fontFamily('mono')
                        ->copyable()
                        ->extraAttributes(['dir' => 'ltr'])
                        ->visibleOn('edit'),
                ]),

            Section::make(__('pages.app_releases.sections.changelog'))
                ->icon(Heroicon::OutlinedDocumentText)
                ->key('changelog', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    Text::make(__('pages.app_releases.hints.changelog')),
                    TranslatableFieldset::make('changelog', __('pages.app_releases.fields.changelog'), self::CHANGELOG_MAX, multiline: true, required: false),
                ]),
        ]);
    }

    /**
     * The APK upload: private disk, the four MIME types finfo reports for APKs, the `.apk` extension, the size ceiling,
     * and a ZipArchive check of the required entries (translated error otherwise).
     */
    public static function apkUpload(): SpatieMediaLibraryFileUpload
    {
        $notAnApk = __('pages.app_releases.errors.not_an_apk');

        return SpatieMediaLibraryFileUpload::make(AppRelease::APK_COLLECTION)
            ->label(__('pages.app_releases.fields.apk'))
            ->helperText(__('pages.app_releases.hints.apk', [
                'size' => (int) round((int) config('asr.uploads.apk_max_kb', 102400) / 1024),
            ]))
            ->collection(AppRelease::APK_COLLECTION)
            ->disk('local')
            ->visibility('private')
            ->acceptedFileTypes(AppRelease::APK_MIME_TYPES)
            ->maxSize((int) config('asr.uploads.apk_max_kb', 102400))
            ->rules([
                'extensions:apk',
                fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($notAnApk): void {
                    $path = $value instanceof TemporaryUploadedFile ? $value->getRealPath() : null;

                    if (is_string($path) && ! ApkArchive::isApk($path)) {
                        $fail($notAnApk);
                    }
                },
            ])
            ->validationMessages([
                'mimetypes' => $notAnApk,
                'extensions' => $notAnApk,
            ]);
    }
}
