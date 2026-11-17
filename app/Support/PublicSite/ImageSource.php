<?php

namespace App\Support\PublicSite;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\ResponsiveImages\ResponsiveImage;

/**
 * An image as public pages render it (`<picture>` with AVIF and WebP sources, contract §2.4, §10.3).
 *
 * Never carries the URL of an original: originals of public images stay on the private disk (P3-N), so `src` is the
 * largest WebP conversion when it exists, else null (callers then use the catalogue default).
 */
final readonly class ImageSource
{
    public function __construct(
        public ?string $src,
        public ?string $webpSrcset,
        public ?string $avifSrcset,
        public ?int $width,
        public ?int $height,
        public string $alt,
    ) {}

    public static function fromMedia(Media $media, string $alt): self
    {
        $webp = self::responsive($media, 'webp');
        $avif = self::responsive($media, 'avif');

        $src = $media->hasGeneratedConversion('webp') ? $media->getUrl('webp') : null;
        $largest = $webp['largest'];

        return new self(
            src: $src,
            webpSrcset: $webp['srcset'],
            avifSrcset: $avif['srcset'],
            width: $largest?->width(),
            height: $largest?->height(),
            alt: $alt,
        );
    }

    public static function fromAsset(string $path, int $width, int $height, string $alt): self
    {
        return new self(
            src: str_starts_with($path, 'http') ? $path : asset(ltrim($path, '/')),
            webpSrcset: null,
            avifSrcset: null,
            width: $width,
            height: $height,
            alt: $alt,
        );
    }

    /**
     * @return array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}
     */
    public function toArray(): array
    {
        return [
            'src' => $this->src,
            'webp_srcset' => $this->webpSrcset,
            'avif_srcset' => $this->avifSrcset,
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt,
        ];
    }

    /**
     * The srcset of a conversion's responsive images without inline `data:` placeholders, and its largest file.
     *
     * @return array{srcset: string|null, largest: ResponsiveImage|null}
     */
    private static function responsive(Media $media, string $conversion): array
    {
        if (! $media->hasGeneratedConversion($conversion)) {
            return ['srcset' => null, 'largest' => null];
        }

        $files = $media->responsiveImages($conversion)->files
            ->filter(fn (ResponsiveImage $image): bool => ! str_starts_with($image->fileName, 'data:'))
            ->sortBy(fn (ResponsiveImage $image): int => $image->width())
            ->values();

        if ($files->isEmpty()) {
            return ['srcset' => null, 'largest' => null];
        }

        $srcset = $files
            ->map(fn (ResponsiveImage $image): string => $image->url().' '.$image->width().'w')
            ->implode(', ');

        return ['srcset' => $srcset, 'largest' => $files->last()];
    }
}
