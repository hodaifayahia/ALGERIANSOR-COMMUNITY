<?php

namespace App\Models;

use App\Enums\PublicPageKey;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\PublicPageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A page of the public section builder (one row per PublicPageKey, seeded by PublicSiteSeeder). Holds the per-locale
 * SEO meta and an optional uploaded Open Graph image; its content is the ordered list of sections.
 * Platform-level (ADR P3-L).
 *
 * @property int $id
 * @property string $uuid
 * @property PublicPageKey $key
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_indexable
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PageSection> $sections
 * @property-read User|null $updater
 */
#[Fillable(['key', 'meta_title', 'meta_description', 'is_indexable', 'updated_by'])]
class PublicPage extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<PublicPageFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity;

    public const string OG_IMAGE_COLLECTION = 'og_image';

    public const string ACTIVITY_LOG = 'website';

    /**
     * @var list<string>
     */
    public array $translatable = ['meta_title', 'meta_description'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_indexable' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => PublicPageKey::class,
            'is_indexable' => 'boolean',
            'updated_by' => 'integer',
        ];
    }

    /**
     * The page row of a key (the seeder guarantees one per key).
     */
    public static function for(PublicPageKey $key): self
    {
        return static::query()->where('key', $key->value)->firstOrFail();
    }

    /**
     * Every section, in display order.
     *
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The sections a visitor sees, in display order.
     *
     * @return HasMany<PageSection, $this>
     */
    public function visibleSections(): HasMany
    {
        return $this->sections()->where('is_visible', true);
    }

    /**
     * The administrator who last edited the page (any institution: an audit need).
     *
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withoutGlobalScope(InstitutionScope::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::OG_IMAGE_COLLECTION);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::OG_IMAGE_COLLECTION], queued: false);
        $this->registerOgConversion([self::OG_IMAGE_COLLECTION]);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(self::ACTIVITY_LOG)
            ->logOnly(['meta_title', 'meta_description', 'is_indexable'])
            ->useAttributeRawValues(['meta_title', 'meta_description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
