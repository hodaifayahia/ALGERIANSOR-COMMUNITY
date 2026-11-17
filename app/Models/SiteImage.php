<?php

namespace App\Models;

use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use App\Support\PublicSite\SiteImages;
use Database\Factories\SiteImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A swappable image of the public site (one row per SiteImageCatalog key). Without an upload the catalogue's default
 * artwork is shown; an upload is re-encoded (EXIF-free public conversions, private original).
 *
 * @property int $id
 * @property string $uuid
 * @property string $key
 * @property string|null $alt
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'alt', 'updated_by'])]
class SiteImage extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<SiteImageFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia;

    public const string IMAGE_COLLECTION = 'image';

    /**
     * The site image that doubles as the default Open Graph image (gets the `og` conversion).
     */
    public const string OG_DEFAULT_KEY = 'og.default';

    /**
     * @var list<string>
     */
    public array $translatable = ['alt'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_by' => 'integer',
        ];
    }

    public static function forKey(string $key): ?self
    {
        return static::query()->where('key', $key)->first();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withoutGlobalScope(InstitutionScope::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::IMAGE_COLLECTION);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::IMAGE_COLLECTION], queued: false);

        if ($this->conversionKey($media) === self::OG_DEFAULT_KEY) {
            $this->registerOgConversion([self::IMAGE_COLLECTION]);
        }
    }

    /**
     * The key the conversions depend on. Spatie registers the conversions of a media item on a fresh `new SiteImage`
     * (ConversionCollection::addConversionsFromRelatedModel), which has no key: the key of the media's row is then
     * read from its loaded `model` relation or from the rows SiteImages reads once per request. Never a lazy load
     * (the `registerMediaConversionsUsingModelInstance` flag would lazy-load `$media->model` on every URL).
     */
    protected function conversionKey(?Media $media): ?string
    {
        $key = $this->getAttribute('key');

        if (is_string($key) || $media === null || $media->getAttribute('model_type') !== $this->getMorphClass()) {
            return is_string($key) ? $key : null;
        }

        if ($media->relationLoaded('model')) {
            $owner = $media->getRelation('model');

            return $owner instanceof self ? $owner->key : null;
        }

        return SiteImages::keyOfRow((int) $media->getAttribute('model_id'));
    }
}
