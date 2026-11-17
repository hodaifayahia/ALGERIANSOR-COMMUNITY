import type { TrackableEvent } from '@/lib/tracking';
import type { LocaleCode } from '@/types';

/**
 * Small helpers shared by the narrative sections (T2): language attributes of text that fell back to another
 * locale (WCAG 3.1.2), link kinds and the conversion event of a call to action.
 */

/** `lang`/`dir` of a text whose `<key>_lang` is set (nothing when the text is in the page's language). */
export function langAttrs(lang: LocaleCode | string | null | undefined): { lang?: string; dir?: 'rtl' | 'ltr' } {
    if (!lang) {
        return {};
    }

    return { lang, dir: lang === 'ar' ? 'rtl' : 'ltr' };
}

/** A site-relative path served by Inertia (`/fr/about`), as opposed to an anchor or an absolute URL. */
export function isInternalPath(href: string): boolean {
    return href.startsWith('/') && !href.startsWith('//');
}

/** The conversion event of a call-to-action link (contract §7.1), from where it leads. */
export function ctaEvent(href: string | null | undefined): TrackableEvent | null {
    if (!href) {
        return null;
    }

    const path = href.split('#')[0].split('?')[0];
    const anchor = href.includes('#') ? href.slice(href.indexOf('#') + 1) : '';

    if (path.endsWith('/register')) {
        return 'cta_join';
    }

    if (anchor === 'apply' || path.endsWith('/partners/apply')) {
        return 'cta_become_partner';
    }

    if (/(^|\/)contact$/.test(path)) {
        return 'cta_contact';
    }

    if (/(^|\/)app(\/download)?$/.test(path)) {
        return 'cta_download_app';
    }

    if (anchor === 'news-social' || anchor === 'newsletter-signup') {
        return 'cta_newsletter';
    }

    return null;
}
