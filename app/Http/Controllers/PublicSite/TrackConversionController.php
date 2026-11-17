<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\ConversionEventType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSite\TrackConversionRequest;
use App\Support\PublicSite\Tracking\AnalyticsConsent;
use App\Support\PublicSite\Tracking\ConversionRecorder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;

/**
 * `POST /_t` (`tracking.store`, throttle:tracking; contract §7.2): first-party conversion events reported by the
 * browser. Always answers 204 (an excess of events is dropped silently by the limiter); invalid events answer 422.
 *
 * When consent is not (or no longer) granted, the identifying cookies `asr_vid` and `asr_hv` are expired: they are
 * HttpOnly, so withdrawing consent in the browser cannot delete them itself.
 */
class TrackConversionController extends Controller
{
    public function __invoke(TrackConversionRequest $request, ConversionRecorder $recorder): Response
    {
        /** @var array{event: string, page?: string|null, locale?: string|null, placement?: string|null, variant?: string|null, referrer?: string|null, utm_source?: string|null, utm_medium?: string|null, utm_campaign?: string|null} $data */
        $data = $request->validated();

        $recorder->record(ConversionEventType::from($data['event']), $request, array_diff_key($data, ['event' => true]));

        if (! AnalyticsConsent::granted($request)) {
            foreach (['visitor_cookie' => 'asr_vid', 'variant_cookie' => 'asr_hv'] as $key => $default) {
                $name = (string) config("asr.tracking.{$key}", $default);

                if ($request->cookies->has($name)) {
                    Cookie::queue(Cookie::forget($name));
                }
            }
        }

        return response()->noContent();
    }
}
