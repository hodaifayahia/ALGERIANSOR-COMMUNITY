<?php

namespace App\Support\PublicSite\Tracking;

use Illuminate\Http\Request;

/**
 * The visitor's analytics consent (contract P3-H, §7): `granted`, `denied` or `unset`.
 *
 * Global Privacy Control (`Sec-GPC: 1`) and Do Not Track (`DNT: 1`) count as a refusal. The first-party cookie
 * `asr_consent` holds `<consent version>:granted|denied` (written by resources/js/lib/tracking.ts and excluded
 * from cookie encryption); a choice made for another version of the notice counts as unset.
 */
final class AnalyticsConsent
{
    public const string GRANTED = 'granted';

    public const string DENIED = 'denied';

    public const string UNSET = 'unset';

    public static function fromRequest(Request $request): string
    {
        if ($request->header('Sec-GPC') === '1' || $request->header('DNT') === '1') {
            return self::DENIED;
        }

        $cookie = $request->cookies->get(self::cookieName());

        if (! is_string($cookie) || ! str_contains($cookie, ':')) {
            return self::UNSET;
        }

        [$version, $choice] = explode(':', $cookie, 2);

        if ($version !== self::version() || ! in_array($choice, [self::GRANTED, self::DENIED], true)) {
            return self::UNSET;
        }

        return $choice;
    }

    public static function granted(Request $request): bool
    {
        return self::fromRequest($request) === self::GRANTED;
    }

    public static function cookieName(): string
    {
        return (string) config('asr.tracking.consent_cookie', 'asr_consent');
    }

    public static function version(): string
    {
        return (string) config('asr.privacy.analytics_consent_version', '2026-11');
    }
}
