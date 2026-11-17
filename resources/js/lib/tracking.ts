import { usePage } from '@inertiajs/vue3';
import type { AnalyticsConsentValue, SharedSite } from '@/types';

/**
 * First-party, privacy-friendly conversion tracking (contract §7.1, ADR P3-H).
 *
 * - Events go to the site's own `/_t` endpoint (no third-party script). Without consent they are anonymous counts;
 *   the server adds a visitor identifier only when the `asr_consent` cookie says `granted`.
 * - Nothing is sent during SSR, in the admin preview, or when analytics is switched off.
 * - The referrer and the UTM tags of the landing URL are sent with the first event of a page load only, so later
 *   in-app navigations are not attributed to the external referrer again.
 * - Global Privacy Control and Do Not Track count as a refusal.
 */
export type TrackableEvent =
    | 'page_view'
    | 'hero_impression'
    | 'cta_join'
    | 'cta_download_app'
    | 'cta_become_partner'
    | 'cta_contact'
    | 'cta_newsletter';

export const CONSENT_CHANGED_EVENT = 'asr:consent-changed';

const PLACEMENT_PATTERN = /^[a-z_:]{1,40}$/;
const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign'] as const;
const UTM_LIMITS: Record<(typeof UTM_KEYS)[number], number> = { utm_source: 60, utm_medium: 60, utm_campaign: 80 };

// Browser-only module state (track() never runs during SSR).
let landingContextSent = false;

function isBrowser(): boolean {
    return typeof window !== 'undefined' && typeof document !== 'undefined';
}

function currentPage(): { site: SharedSite | undefined; pageKey: string | null; preview: boolean } {
    try {
        const page = usePage();
        const props = page.props as Record<string, unknown>;
        const pageKey = typeof props.pageKey === 'string' ? props.pageKey : legalPageKey(page.component);

        return { site: props.site as SharedSite | undefined, pageKey, preview: Boolean(props.preview) };
    } catch {
        return { site: undefined, pageKey: null, preview: false };
    }
}

function legalPageKey(component: string | undefined): string | null {
    const match = /^legal\/([A-Za-z]+)$/.exec(component ?? '');

    return match ? match[1].toLowerCase() : null;
}

function readCookie(name: string): string | null {
    if (!isBrowser()) {
        return null;
    }

    const prefix = `${name}=`;

    for (const part of document.cookie.split(';')) {
        const cookie = part.trim();

        if (cookie.startsWith(prefix)) {
            try {
                return decodeURIComponent(cookie.slice(prefix.length));
            } catch {
                return null;
            }
        }
    }

    return null;
}

/** Global Privacy Control or Do Not Track: the browser refuses tracking. */
export function browserRefusesTracking(): boolean {
    if (!isBrowser()) {
        return false;
    }

    const nav = navigator as Navigator & { globalPrivacyControl?: boolean; msDoNotTrack?: string };

    return nav.globalPrivacyControl === true || nav.doNotTrack === '1' || nav.msDoNotTrack === '1';
}

function landingContext(): Record<string, string> {
    if (landingContextSent) {
        return {};
    }

    landingContextSent = true;
    const context: Record<string, string> = {};

    if (document.referrer) {
        context.referrer = document.referrer.slice(0, 2048);
    }

    const query = new URLSearchParams(window.location.search);

    for (const key of UTM_KEYS) {
        const value = query.get(key)?.trim();

        if (value) {
            context[key] = value.slice(0, UTM_LIMITS[key]);
        }
    }

    return context;
}

export function track(event: TrackableEvent, data?: { placement?: string; variant?: string }): void {
    if (!isBrowser() || typeof fetch !== 'function') {
        return;
    }

    const { site, pageKey, preview } = currentPage();

    if (!site?.analytics?.enabled || preview) {
        return;
    }

    const payload: Record<string, string> = { event };

    if (pageKey) {
        payload.page = pageKey;
    }

    const locale = document.documentElement.lang;

    if (locale === 'ar' || locale === 'fr' || locale === 'en') {
        payload.locale = locale;
    }

    if (data?.placement && PLACEMENT_PATTERN.test(data.placement)) {
        payload.placement = data.placement;
    }

    if (data?.variant === 'a' || data?.variant === 'b') {
        payload.variant = data.variant;
    }

    Object.assign(payload, landingContext());

    const headers: Record<string, string> = {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    const xsrf = readCookie('XSRF-TOKEN');

    if (xsrf) {
        headers['X-XSRF-TOKEN'] = xsrf;
    }

    try {
        void fetch('/_t', {
            method: 'POST',
            keepalive: true,
            credentials: 'same-origin',
            headers,
            body: JSON.stringify(payload),
        }).catch(() => undefined);
    } catch {
        // Tracking never breaks the page.
    }
}

export function analyticsConsent(): AnalyticsConsentValue {
    if (browserRefusesTracking()) {
        return 'denied';
    }

    const { site } = currentPage();
    const name = site?.analytics?.consent_cookie ?? 'asr_consent';
    const version = site?.analytics?.consent_version;
    const cookie = readCookie(name);

    if (cookie && version) {
        const [cookieVersion, choice] = cookie.split(':', 2);

        if (cookieVersion === version && (choice === 'granted' || choice === 'denied')) {
            return choice;
        }

        return 'unset';
    }

    return site?.analytics?.consent ?? 'unset';
}

/** Writes `asr_consent=<version>:<value>` (first-party, Path=/, SameSite=Lax, Secure on https). */
export function setAnalyticsConsent(value: 'granted' | 'denied'): void {
    if (!isBrowser()) {
        return;
    }

    const { site } = currentPage();
    const name = site?.analytics?.consent_cookie ?? 'asr_consent';
    const version = site?.analytics?.consent_version ?? '';
    const days = site?.analytics?.consent_days ?? 180;
    const secure = window.location.protocol === 'https:' ? '; Secure' : '';

    // `:` and the version's characters are valid cookie octets: the value is written as is.
    document.cookie = `${name}=${version}:${value}; Path=/; Max-Age=${days * 86400}; SameSite=Lax${secure}`;

    window.dispatchEvent(new CustomEvent(CONSENT_CHANGED_EVENT, { detail: value }));
}
