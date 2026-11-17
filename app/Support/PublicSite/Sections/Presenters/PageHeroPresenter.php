<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * The header of every page except home (contract §3.2 `page_hero`): the section heading is the page's `h1`, plus
 * optional calls to action, an illustration (site image key) and a note (e.g. the teacher approval note).
 */
final class PageHeroPresenter implements SectionPresenter
{
    /**
     * Always a payload: the heading and intro columns carry the page header even without CMS content.
     *
     * @return SectionPayload `data`: array{primary_cta: string|null, primary_href: string|null, secondary_cta: string|null, secondary_href: string|null, image: array<string, mixed>|null, note: string|null, note_lang?: string}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $primaryCta = $context->text($section->contentValue('primary_cta'));
        $primaryHref = $context->href($this->string($section->contentValue('primary_href')));
        $secondaryCta = $context->text($section->contentValue('secondary_cta'));
        $secondaryHref = $context->href($this->string($section->contentValue('secondary_href')));
        $image = $this->string($section->contentValue('image'));
        $note = $context->localized($section->contentValue('note'));

        $data = [
            'primary_cta' => $primaryHref !== null ? $primaryCta : null,
            'primary_href' => $primaryCta !== null ? $primaryHref : null,
            'secondary_cta' => $secondaryHref !== null ? $secondaryCta : null,
            'secondary_href' => $secondaryCta !== null ? $secondaryHref : null,
            'image' => $image !== null && SiteImageCatalog::has($image) ? $context->image($image) : null,
            'note' => $note['text'] ?? null,
        ];

        if (($note['lang'] ?? null) !== null) {
            $data['note_lang'] = $note['lang'];
        }

        return SectionPayload::static($data);
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
