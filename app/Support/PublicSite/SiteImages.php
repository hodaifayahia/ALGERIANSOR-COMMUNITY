<?php

namespace App\Support\PublicSite;

use App\Models\SiteImage;
use Illuminate\Container\Attributes\Scoped;
use InvalidArgumentException;

/**
 * Reader of the swappable site images (contract §2.4, §9.4): the uploaded image of the `site_images` row when its
 * conversions exist, else the default artwork of the catalogue.
 *
 * A page shows dozens of site images, so the rows are read once per request with their media (two queries) and kept
 * in this scoped instance (`#[Scoped]`: reset between requests and queued jobs, Octane-safe, no static state).
 * ContentVersion::bump(), which runs on every save or delete of a site image or of its media, drops the instance, so
 * a page built later in the same request sees the change.
 */
#[Scoped]
final class SiteImages
{
    /** Media collection of a site image (single file). */
    public const string COLLECTION = 'image';

    /**
     * Rows read in this request, by catalogue key, with their media loaded.
     *
     * @var array<string, SiteImage>|null
     */
    private ?array $rows = null;

    /**
     * @throws InvalidArgumentException for a key that is not in SiteImageCatalog
     */
    public static function get(string $key, ?string $alt = null): ImageSource
    {
        $entries = SiteImageCatalog::entries();

        if (! array_key_exists($key, $entries)) {
            throw new InvalidArgumentException("Unknown site image key [{$key}].");
        }

        $entry = $entries[$key];
        $row = self::find($key);
        $alt ??= $row === null ? '' : (LocalizedValue::resolveWithLang($row->getTranslations('alt'), app()->getLocale())['text'] ?? '');

        $media = $row?->getFirstMedia(self::COLLECTION);

        if ($media !== null) {
            $image = ImageSource::fromMedia($media, $alt);

            if ($image->src !== null) {
                return $image;
            }
        }

        return ImageSource::fromAsset($entry['default'], $entry['width'], $entry['height'], $alt);
    }

    /**
     * The row of a key with its media loaded, from the rows read once in this request (null when it is missing).
     */
    public static function find(string $key): ?SiteImage
    {
        return app(self::class)->rows()[$key] ?? null;
    }

    /**
     * The catalogue key of a row id, from the rows read once in this request (null when it is missing). Used by
     * SiteImage::registerMediaConversions(), which Spatie calls on a fresh model for every conversion URL.
     */
    public static function keyOfRow(int $id): ?string
    {
        foreach (app(self::class)->rows() as $key => $row) {
            if ($row->getKey() === $id) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Drops the rows read in this request (public content changed).
     */
    public static function forget(): void
    {
        app()->forgetInstance(self::class);
    }

    /**
     * @return array<string, SiteImage>
     */
    private function rows(): array
    {
        return $this->rows ??= SiteImage::query()->with('media')->get()->keyBy('key')->all();
    }
}
