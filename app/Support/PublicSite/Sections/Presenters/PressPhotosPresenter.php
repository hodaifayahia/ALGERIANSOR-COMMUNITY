<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * `press_photos` (/media-kit): team photos cleared for press use, uploaded to the section (media collection `photos`,
 * contract §2.2) with their credit (custom property `credit`). Originals stay private: pages show the re-encoded WebP/
 * AVIF conversions (EXIF removed) and journalists download the `download` conversion (JPEG, at most 3000 px). Photos
 * whose conversions are not ready yet are left out. Empty (hidden by default) until a photo is uploaded.
 *
 * Payload `data`: array{photos: list<array{id: string, image: array<string, mixed>, credit: string|null, download_url: string|null}>}
 */
class PressPhotosPresenter implements SectionPresenter
{
    public const string COLLECTION = 'photos';

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $photos = [];

        foreach ($section->getMedia(self::COLLECTION) as $media) {
            /** @var Media $media */
            $credit = $context->text($media->getCustomProperty('credit'));
            $alt = $context->text($media->getCustomProperty('alt')) ?? $credit ?? ($context->text($section->getTranslations('heading')) ?? '');
            $image = ImageSource::fromMedia($media, $alt)->toArray();

            if ($image['src'] === null) {
                continue;
            }

            $photos[] = [
                'id' => (string) $media->uuid,
                'image' => $image,
                'credit' => $credit,
                'download_url' => $media->hasGeneratedConversion('download') ? $media->getUrl('download') : null,
            ];
        }

        return $photos === [] ? SectionPayload::empty() : SectionPayload::live(['photos' => $photos]);
    }
}
