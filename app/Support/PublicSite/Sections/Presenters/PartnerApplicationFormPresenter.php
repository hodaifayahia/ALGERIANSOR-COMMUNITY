<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicPageKey;
use App\Models\PageSection;
use App\Support\Partners\PartnerApplicationFormProps;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use Illuminate\Support\Facades\App;

/**
 * `partner_application_form` (Phase 3 contract §3.2, §8.3): the Phase 2 "Become a partner" form embedded in
 * `/for-partners#apply`. Its props are those of the Phase 2 page (PartnerApplicationFormProps, so the two never
 * drift), with option labels in the page's language, plus `redirect_to`: the page's own URL, which the Phase 2
 * controller accepts (allowlisted) to come back here after a submission.
 */
final class PartnerApplicationFormPresenter implements SectionPresenter
{
    public function __construct(private readonly PartnerApplicationFormProps $props) {}

    /**
     * A static payload: the PartnerApplicationFormProps array plus `redirect_to` (string|null, set on /for-partners).
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $previous = App::getLocale();
        $switch = $previous !== $context->locale->value;

        try {
            if ($switch) {
                App::setLocale($context->locale->value);
            }

            $props = ($this->props)();
        } finally {
            if ($switch) {
                App::setLocale($previous);
            }
        }

        return SectionPayload::static([
            ...$props,
            'redirect_to' => $context->page === PublicPageKey::ForPartners
                ? LocalizedUrl::page(PublicPageKey::ForPartners, $context->locale)
                : null,
        ]);
    }
}
