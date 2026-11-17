<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `fact_sheet` (/media-kit): the link to the printable fact sheet (ADR P3-J: a print-optimised page, "Print / save as
 * PDF"), with the date of the live figures it is generated from (the section intro may contain `{date}`, which the
 * component replaces with that date in the page's locale).
 *
 * Payload `data`: array{url: string, generated_at: string}
 */
class FactSheetPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        return SectionPayload::static([
            'url' => LocalizedUrl::route('media-kit.fact-sheet', [], $context->locale),
            'generated_at' => $context->stats()->generatedAt()->toIso8601String(),
        ]);
    }
}
