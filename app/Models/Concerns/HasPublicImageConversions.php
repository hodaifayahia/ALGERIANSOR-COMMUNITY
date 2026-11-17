<?php

namespace App\Models\Concerns;

use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\Conversions\Conversion;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\MediaCollection;

/**
 * Public image rule of Phase 3 (contract §2.2, §2.3, ADR P3-N): raster uploads only (never SVG), the original on the
 * private `local` disk, only re-encoded conversions (GD driver, EXIF/GPS dropped) on the `public` disk. Nothing ever
 * links to an original.
 *
 * Call registerPublicImageConversions() once per model with every image collection so conversion names never collide.
 * The model also uses Spatie's InteractsWithMedia.
 *
 * @phpstan-require-implements HasMedia
 */
trait HasPublicImageConversions
{
    /**
     * Provided by Spatie\MediaLibrary\InteractsWithMedia.
     */
    abstract public function addMediaCollection(string $name): MediaCollection;

    /**
     * Accepted image mime types: JPEG, PNG, WebP, plus AVIF when GD can read it.
     *
     * @return list<string>
     */
    public static function publicImageMimeTypes(): array
    {
        $mimes = ['image/jpeg', 'image/png', 'image/webp'];

        if (function_exists('imagecreatefromavif')) {
            $mimes[] = 'image/avif';
        }

        return $mimes;
    }

    /**
     * Whether AVIF conversions are produced (config switch AND a GD build that writes AVIF).
     */
    public static function writesAvif(): bool
    {
        return (bool) config('asr.images.avif') && function_exists('imageavif');
    }

    /**
     * A media collection following the image rule: raster mimes, private original, public conversions.
     */
    protected function addPublicImageCollection(string $name, bool $singleFile = true): MediaCollection
    {
        $collection = $this->addMediaCollection($name)
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(static::publicImageMimeTypes());

        return $singleFile ? $collection->singleFile() : $collection;
    }

    /**
     * `webp` (and `avif`) responsive conversions up to 1920 px, plus a 480 px `thumb` for admin tables.
     *
     * @param  list<string>  $collections
     */
    protected function registerPublicImageConversions(array $collections, bool $queued = true): void
    {
        $this->addPublicImageConversion('webp', 'webp', Fit::Max, 1920, 1920, 80, $collections, $queued, responsive: true);
        $this->addPublicImageConversion('thumb', 'webp', Fit::Max, 480, 480, 80, $collections, $queued);

        if (static::writesAvif()) {
            $this->addPublicImageConversion('avif', 'avif', Fit::Max, 1920, 1920, 60, $collections, $queued, responsive: true);
        }
    }

    /**
     * `download`: the JPEG journalists download (press photos only).
     *
     * @param  list<string>  $collections
     */
    protected function registerDownloadConversion(array $collections, bool $queued = true): void
    {
        $this->addPublicImageConversion('download', 'jpg', Fit::Max, 3000, 3000, 90, $collections, $queued);
    }

    /**
     * `og`: a 1200×630 JPEG for social crawlers (which do not all read WebP/AVIF).
     *
     * @param  list<string>  $collections
     */
    protected function registerOgConversion(array $collections): void
    {
        $this->addPublicImageConversion('og', 'jpg', Fit::Crop, 1200, 630, 85, $collections, queued: false);
    }

    /**
     * One re-encoded conversion (the GD driver drops EXIF/GPS metadata). Conversion's own settings come first: the
     * image manipulations are proxied to the image driver by Conversion::__call().
     *
     * @param  list<string>  $collections
     */
    private function addPublicImageConversion(
        string $name,
        string $format,
        Fit $fit,
        int $width,
        int $height,
        int $quality,
        array $collections,
        bool $queued,
        bool $responsive = false,
    ): Conversion {
        $conversion = $this->addMediaConversion($name)
            ->performOnCollections(...$collections)
            ->withResponsiveImages($responsive);

        if (! $queued) {
            $conversion->nonQueued();
        }

        $conversion->format($format);
        $conversion->fit($fit, $width, $height);
        $conversion->quality($quality);

        return $conversion;
    }
}
