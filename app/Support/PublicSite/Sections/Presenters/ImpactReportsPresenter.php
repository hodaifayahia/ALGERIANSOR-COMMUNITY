<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * `impact_reports` (/impact): the annual reports uploaded to the section (media collection `reports`, PDF files on
 * the public disk, contract §2.2) with their translated title (custom property `title`) and year (custom property
 * `year`), newest year first. Empty until a report is uploaded (the component then says when the first report comes).
 *
 * Payload `data`: array{reports: list<array{id: string, title: string, title_lang?: string, year: int|null, url: string, size_bytes: int}>}
 */
class ImpactReportsPresenter implements SectionPresenter
{
    public const string COLLECTION = 'reports';

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $reports = $section->getMedia(self::COLLECTION)
            ->map(function (Media $media) use ($context): array {
                $title = $context->localized($media->getCustomProperty('title'));
                $year = StoryTimelinePresenter::year($media->getCustomProperty('year'));
                $fallback = $year !== null ? (string) $year : pathinfo($media->file_name, PATHINFO_FILENAME);

                $report = ['id' => (string) $media->uuid];
                StoryTimelinePresenter::put($report, 'title', $title ?? ['text' => $fallback, 'lang' => null]);
                $report['year'] = $year;
                $report['url'] = $media->getUrl();
                $report['size_bytes'] = (int) $media->size;

                return $report;
            })
            ->sortByDesc(fn (array $report): int => $report['year'] ?? 0)
            ->values()
            ->all();

        return $reports === [] ? SectionPayload::empty() : SectionPayload::live(['reports' => $reports]);
    }
}
