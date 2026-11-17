<?php

namespace App\Models;

use App\Enums\AppReleaseStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\AppReleaseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Translatable\HasTranslations;

/**
 * An Android APK release of the ASR app. The APK lives on the private disk and is streamed by the download route;
 * only published releases are offered (the highest version code with an APK is the current one).
 *
 * @property int $id
 * @property string $uuid
 * @property string $version_name
 * @property int $version_code
 * @property string $min_android
 * @property int|null $size_bytes
 * @property string|null $sha256
 * @property string|null $changelog Limited Markdown, rendered through SafeMarkdown
 * @property AppReleaseStatus $status
 * @property Carbon|null $published_at
 * @property int $download_count
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 */
#[Fillable([
    'version_name',
    'version_code',
    'min_android',
    'size_bytes',
    'sha256',
    'changelog',
    'status',
    'published_at',
    'download_count',
    'created_by',
])]
class AppRelease extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<AppReleaseFactory> */
    use HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity;

    public const string APK_COLLECTION = 'apk';

    /**
     * finfo often reports an APK as a ZIP or Java archive; the upload field also requires the `.apk` extension and
     * the archive is checked for AndroidManifest.xml and classes.dex (contract §2.2).
     *
     * @var list<string>
     */
    public const array APK_MIME_TYPES = [
        'application/vnd.android.package-archive',
        'application/zip',
        'application/java-archive',
        'application/octet-stream',
    ];

    /**
     * @var list<string>
     */
    public array $translatable = ['changelog'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_android' => '8.0',
        'status' => 'draft',
        'download_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version_code' => 'integer',
            'size_bytes' => 'integer',
            'status' => AppReleaseStatus::class,
            'published_at' => 'datetime',
            'download_count' => 'integer',
            'created_by' => 'integer',
        ];
    }

    /**
     * The release offered for download: published, with an APK file, highest version code.
     */
    public static function current(): ?self
    {
        return static::query()
            ->where('status', AppReleaseStatus::Published->value)
            ->whereHas('media', fn ($query) => $query->where('collection_name', self::APK_COLLECTION))
            ->orderByDesc('version_code')
            ->first();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withoutGlobalScope(InstitutionScope::class);
    }

    public function hasApk(): bool
    {
        return $this->getFirstMedia(self::APK_COLLECTION) !== null;
    }

    /**
     * The public facts of the release (changelog in the current locale, falling back to Arabic).
     *
     * @return array{version: string, version_code: int, size_bytes: int|null, sha256: string|null, released_at: string|null, min_android: string, download_url: string, changelog: string|null}
     */
    public function toPublicArray(): array
    {
        $changelog = $this->getTranslation('changelog', app()->getLocale());

        return [
            'version' => $this->version_name,
            'version_code' => $this->version_code,
            'size_bytes' => $this->size_bytes,
            'sha256' => $this->sha256,
            'released_at' => $this->published_at?->toIso8601String(),
            'min_android' => $this->min_android,
            'download_url' => route('app.download'),
            'changelog' => is_string($changelog) && trim($changelog) !== '' ? $changelog : null,
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::APK_COLLECTION)
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(self::APK_MIME_TYPES);
    }

    /**
     * `download_count` is not logged (every download would write an entry).
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly(['version_name', 'version_code', 'min_android', 'size_bytes', 'sha256', 'changelog', 'status', 'published_at'])
            ->useAttributeRawValues(['changelog'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
