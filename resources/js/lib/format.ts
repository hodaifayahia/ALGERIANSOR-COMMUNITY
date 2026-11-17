import type { LocaleCode } from '@/types';

/**
 * Locale-aware formatting for public pages (contract §10.1). Arabic uses `ar-DZ` with Latin digits, as written in
 * Algeria; dates use the Algiers time zone so server-rendered and hydrated output agree.
 */
const intlLocales: Record<LocaleCode, string> = {
    ar: 'ar-DZ-u-nu-latn',
    fr: 'fr-DZ',
    en: 'en-GB',
};

const TIME_ZONE = 'Africa/Algiers';

export function intlLocale(locale: LocaleCode | string): string {
    return intlLocales[locale as LocaleCode] ?? intlLocales.ar;
}

export function formatNumber(
    value: number,
    locale: LocaleCode | string,
    options: Intl.NumberFormatOptions = {},
): string {
    return new Intl.NumberFormat(intlLocale(locale), options).format(value);
}

/** 1 200 → "1.2K" / "1,2 k" / "1.2 ألف" style compact notation. */
export function formatCompact(value: number, locale: LocaleCode | string): string {
    return new Intl.NumberFormat(intlLocale(locale), { notation: 'compact', maximumFractionDigits: 1 }).format(value);
}

export function formatDate(
    value: string | Date | null | undefined,
    locale: LocaleCode | string,
    options: Intl.DateTimeFormatOptions = { dateStyle: 'long' },
): string {
    if (!value) {
        return '';
    }

    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(intlLocale(locale), { timeZone: TIME_ZONE, ...options }).format(date);
}

/** Bytes as a localized size with a unit (kB, MB, GB). */
export function formatFileSize(bytes: number | null | undefined, locale: LocaleCode | string): string {
    if (bytes === null || bytes === undefined || !Number.isFinite(bytes) || bytes < 0) {
        return '';
    }

    const units = ['byte', 'kilobyte', 'megabyte', 'gigabyte'] as const;
    let value = bytes;
    let unit = 0;

    while (value >= 1000 && unit < units.length - 1) {
        value /= 1000;
        unit += 1;
    }

    return new Intl.NumberFormat(intlLocale(locale), {
        style: 'unit',
        unit: units[unit],
        unitDisplay: 'short',
        maximumFractionDigits: unit === 0 ? 0 : 1,
    }).format(value);
}
