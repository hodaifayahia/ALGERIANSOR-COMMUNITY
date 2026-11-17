<?php

namespace App\Listeners\PublicSite;

use App\Enums\ConversionEventType;
use App\Support\PublicSite\Tracking\AnalyticsConsent;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Auth\Events\Registered;

/**
 * Records the `sign_up` conversion of a registration (contract §7.2, P3-Q). It never reads or stores the user: with
 * analytics consent, only the hero variant of the `asr_hv` cookie and the visitor id of the `asr_vid` cookie (read by
 * the recorder) are kept; without consent the event is fully anonymous. Auto-discovered.
 */
class RecordSignUpConversion
{
    public function __construct(protected ConversionRecorder $recorder) {}

    public function handle(Registered $event): void
    {
        $request = request();
        $variant = null;

        if (AnalyticsConsent::granted($request)) {
            $remembered = $request->cookies->get((string) config('asr.tracking.variant_cookie', 'asr_hv'));
            $variant = in_array($remembered, ['a', 'b'], true) ? $remembered : null;
        }

        $this->recorder->record(ConversionEventType::SignUp, $request, ['variant' => $variant]);
    }
}
