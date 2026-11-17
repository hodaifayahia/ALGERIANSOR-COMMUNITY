<?php

namespace App\Support\PublicSite\Tracking;

use App\Enums\ConversionEventType;
use App\Models\ConversionEvent;
use App\Settings\PublicSiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Throwable;

/**
 * Stores first-party conversion events (contract §7.2, ADR P3-H, P3-Q).
 *
 * - Nothing is recorded when analytics is switched off, for bots (`asr.tracking.bot_pattern`) and for prefetches.
 * - Stored: the event, page, locale, hero variant, placement, the device class derived from the user agent (the user
 *   agent itself is not stored), the referrer's host (own host → null) and UTM tags. Never an IP address, a user agent
 *   or a user id.
 * - A visitor identifier (`asr_vid`, UUID v4, 180 days) exists only with analytics consent: it is created when the
 *   browser reports an event, and only read (never created) for server-side events. Without consent nothing
 *   identifies the visitor.
 * - Never throws: a failure is reported and the event dropped.
 */
class DatabaseConversionRecorder implements ConversionRecorder
{
    public function record(ConversionEventType $type, Request $request, array $attributes = []): void
    {
        try {
            if (! (bool) PublicSiteSettings::valueOrDefault('analytics_enabled') || $this->isBot($request)) {
                return;
            }

            $values = [
                'event' => $type,
                'page' => $this->short($attributes['page'] ?? null, 40),
                'locale' => $this->short($attributes['locale'] ?? null, 5),
                'variant' => in_array($attributes['variant'] ?? null, ['a', 'b'], true) ? $attributes['variant'] : null,
                'placement' => $this->placement($attributes['placement'] ?? null),
                'visitor_id' => $this->visitorId($request, create: $type->isClientReportable()),
                'device' => $this->device((string) $request->userAgent()),
                'referrer_host' => $this->referrerHost($attributes['referrer'] ?? null, $request),
                'utm_source' => $this->short($attributes['utm_source'] ?? null, 60),
                'utm_medium' => $this->short($attributes['utm_medium'] ?? null, 60),
                'utm_campaign' => $this->short($attributes['utm_campaign'] ?? null, 80),
            ];

            ConversionEvent::query()->create($values);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function isBot(Request $request): bool
    {
        $purpose = strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? $request->header('X-Purpose') ?? ''));

        if (str_contains($purpose, 'prefetch') || str_contains($purpose, 'preview')) {
            return true;
        }

        $agent = (string) $request->userAgent();
        $pattern = (string) config('asr.tracking.bot_pattern', '/bot|crawl|spider/i');

        return $agent !== '' && @preg_match($pattern, $agent) === 1;
    }

    /**
     * `mobile`, `tablet` or `desktop` (null without a user agent).
     */
    public function device(string $userAgent): ?string
    {
        if (trim($userAgent) === '') {
            return null;
        }

        if (preg_match('/ipad|tablet|kindle|silk|playbook|android(?!.*mobile)/i', $userAgent) === 1) {
            return 'tablet';
        }

        if (preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $userAgent) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * The referrer's host only (lower case, without `www.`), or null for the site's own host or an invalid URL.
     */
    public function referrerHost(mixed $referrer, Request $request): ?string
    {
        if (! is_string($referrer) || trim($referrer) === '') {
            return null;
        }

        $host = parse_url(trim($referrer), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $host = strtolower($host);
        $own = array_filter([strtolower($request->getHost()), strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST))]);

        if (in_array($host, $own, true)) {
            return null;
        }

        return $this->short(Str::startsWith($host, 'www.') ? substr($host, 4) : $host, 100);
    }

    /**
     * The consented visitor id: the `asr_vid` cookie, or (for browser events only) a new one queued on the response.
     */
    protected function visitorId(Request $request, bool $create): ?string
    {
        if (! AnalyticsConsent::granted($request)) {
            return null;
        }

        $name = (string) config('asr.tracking.visitor_cookie', 'asr_vid');
        $current = $request->cookies->get($name);

        if (is_string($current) && Str::isUuid($current)) {
            return strtolower($current);
        }

        if (! $create) {
            return null;
        }

        $id = (string) Str::uuid();

        Cookie::queue(Cookie::make(
            $name,
            $id,
            (int) config('asr.tracking.visitor_cookie_days', 180) * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $id;
    }

    /**
     * Placements come from `/_t` (validated by TrackConversionRequest) and from server events, whose placement may be
     * a section's admin-entered `source` option: anything outside lower-case letters, digits, `_` and `:` is dropped.
     */
    protected function placement(mixed $value): ?string
    {
        $value = $this->short($value, 40);

        return $value !== null && preg_match('/^[a-z0-9_:]+$/', $value) === 1 ? $value : null;
    }

    protected function short(mixed $value, int $length): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }
}
