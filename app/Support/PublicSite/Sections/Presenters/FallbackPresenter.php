<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * Presenter of every section type whose owner has not added its own presenter yet (convention P3-B): the section's
 * CMS content, resolved in the page's locale with the placeholder rule.
 */
final class FallbackPresenter implements SectionPresenter
{
    /**
     * A static payload `{content: array}`.
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $content = $section->content ?? [];
        $resolved = $context->items([$content])[0] ?? [];

        return SectionPayload::static(['content' => $resolved]);
    }
}
