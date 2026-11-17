<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Http\Requests\PublicSite\SubscribeNewsletterRequest;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `newsletter_signup` (Phase 3 contract §3.2, §8.2): the newsletter form, addable on any page. Its placement
 * (`source`, kept with the subscription for the funnel) is the `source` option, else the page key. The form itself is
 * hidden by the component while the `newsletter` module is off.
 */
final class NewsletterSignupPresenter implements SectionPresenter
{
    /**
     * A static payload `{source: string, pending_days: int}` (`pending_days`: retention of unconfirmed requests, shown
     * in the processing details of the form).
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $source = $section->option('source');

        return SectionPayload::static([
            'source' => is_string($source) && preg_match(SubscribeNewsletterRequest::SOURCE_PATTERN, $source) === 1
                ? $source
                : $context->page->value,
            'pending_days' => (int) config('asr.privacy.newsletter_pending_days'),
        ]);
    }
}
