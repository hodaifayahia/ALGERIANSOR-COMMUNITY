<?php

namespace App\Listeners\PublicSite;

use App\Enums\ConversionEventType;
use App\Enums\PublicPageKey;
use App\Http\Requests\Partners\StorePartnerApplicationRequest;
use App\Models\PartnerApplication;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\Request;

/**
 * Records the `partner_application_submitted` conversion (Phase 3 contract §7.2). Registered by PublicSiteServiceProvider
 * on `eloquent.created: App\Models\PartnerApplication` (the payload is the new application).
 *
 * Only the event is counted: nothing about the applicant or the organisation reaches the conversion table (P3-Q).
 * Applications created outside a routed web request (seeders, factories, the console) are not visits and are not
 * counted. The placement tells the form embedded in `/for-partners` from the stand-alone `/partners/apply` page.
 */
class RecordPartnerApplicationConversion
{
    public const string PLACEMENT_EMBEDDED = 'for_partners';

    public const string PLACEMENT_PAGE = 'partners_apply';

    public function __construct(private readonly ConversionRecorder $recorder) {}

    public function handle(PartnerApplication $application): void
    {
        $request = request();

        if (! $request instanceof Request || $request->route() === null) {
            return;
        }

        $embedded = $request->filled(StorePartnerApplicationRequest::REDIRECT_FIELD);

        $this->recorder->record(ConversionEventType::PartnerApplicationSubmitted, $request, [
            'page' => $embedded ? PublicPageKey::ForPartners->value : null,
            'placement' => $embedded ? self::PLACEMENT_EMBEDDED : self::PLACEMENT_PAGE,
        ]);
    }
}
