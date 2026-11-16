import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { LocaleCode } from '@/types';

/**
 * BCP 47 tags for dates and numbers: Algerian Arabic month names (جانفي، فيفري…) with Western digits, as used in
 * Algeria, and the Algerian time zone so server-rendered and hydrated dates agree.
 */
const intlLocales: Record<LocaleCode, string> = {
    ar: 'ar-DZ-u-nu-latn',
    fr: 'fr-DZ',
    en: 'en-GB',
};

const TIME_ZONE = 'Africa/Algiers';

/**
 * The interface locale chosen by the server (shared `app` prop) and locale-aware formatting helpers.
 */
export function useLocale() {
    const page = usePage();

    const locale = computed<LocaleCode>(() => page.props.app.locale);
    const direction = computed(() => page.props.app.direction);
    const locales = computed(() => page.props.app.locales);
    const intlLocale = computed(() => intlLocales[locale.value] ?? intlLocales.ar);

    function formatDate(
        value: string | Date | null | undefined,
        options: Intl.DateTimeFormatOptions = { dateStyle: 'long' },
    ): string {
        if (!value) {
            return '';
        }

        const date = value instanceof Date ? value : new Date(value);

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        return new Intl.DateTimeFormat(intlLocale.value, { timeZone: TIME_ZONE, ...options }).format(date);
    }

    function formatNumber(value: number, options: Intl.NumberFormatOptions = {}): string {
        return new Intl.NumberFormat(intlLocale.value, options).format(value);
    }

    return { locale, direction, locales, intlLocale, formatDate, formatNumber };
}
