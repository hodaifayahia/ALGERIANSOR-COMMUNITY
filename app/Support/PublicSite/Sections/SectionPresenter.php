<?php

namespace App\Support\PublicSite\Sections;

use App\Models\PageSection;

/**
 * Turns a page section into the `data` its Vue component renders (contract §3, P3-B).
 *
 * One presenter per SectionType, found by convention (`Presenters\<Studly>Presenter`); the payload is cached and shown
 * to every visitor, so a presenter never depends on the signed-in user and never opens its own institution context
 * (it runs inside PublicPageBuilder's runUnrestricted, rule R1). Returning null drops the section.
 */
interface SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload;
}
