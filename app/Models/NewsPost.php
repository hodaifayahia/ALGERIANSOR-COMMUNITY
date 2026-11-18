<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use App\Support\PublicSite\LocalizedUrl;
use Database\Factories\NewsPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A news article (Phase 8 contract §4, ADR P8-F): platform-level public content managed by administrators and the
 * media cell. `published_at` null = draft, in the future = scheduled; one ASCII slug for every locale; sanitized HTML
 * bodies per locale; cover original on the private disk, only its re-encoded `card` conversion (no EXIF/GPS) is
 * public (ADR P3-N public image rule, QA-003).
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $title
 * @property string|null $excerpt
 * @property string $body
 * @property NewsCategory $category
 * @property Carbon|null $published_at
 * @property bool $is_featured
 * @property int|null $author_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $author
 */
#[Fillable([
    'slug',
    'title',
    'excerpt',
    'body',
    'category',
    'published_at',
    'is_featured',
    'author_id',
])]
class NewsPost extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<NewsPostFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity, SoftDeletes;

    public const string COVER_COLLECTION = 'cover';

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'excerpt', 'body'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_featured' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => NewsCategory::class,
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'author_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * Published: a publication date that is not in the future (soft-deleted rows are excluded by SoftDeletes).
     *
     * @param  Builder<NewsPost>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('published_at'))
            ->where($query->qualifyColumn('published_at'), '<=', now());
    }

    /**
     * Featured articles first, then the newest.
     *
     * @param  Builder<NewsPost>  $query
     */
    #[Scope]
    protected function featuredFirst(Builder $query): void
    {
        $query->orderByDesc($query->qualifyColumn('is_featured'))
            ->orderByDesc($query->qualifyColumn('published_at'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->lte(now()) && ! $this->trashed();
    }

    public function isScheduled(): bool
    {
        return $this->published_at !== null && $this->published_at->isFuture();
    }

    /**
     * The public article page in a locale (default: the current one).
     */
    public function url(?Locale $locale = null): string
    {
        return LocalizedUrl::route('news.show', ['slug' => $this->slug], $locale);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $cover = $this->getFirstMedia(self::COVER_COLLECTION);

        if ($cover === null || ! $cover->hasGeneratedConversion($conversion)) {
            return null;
        }

        return $cover->getUrl($conversion);
    }

    public function registerMediaCollections(): void
    {
        // Original on the private disk, conversions (re-encoded by GD, metadata dropped) on the public disk.
        $this->addPublicImageCollection(self::COVER_COLLECTION)
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->performOnCollections(self::COVER_COLLECTION)
            ->nonQueued()
            ->fit(Fit::Crop, 1200, 630)
            ->format('webp');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['slug', 'title', 'excerpt', 'category', 'published_at', 'is_featured'])
            ->useAttributeRawValues(['title', 'excerpt'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
