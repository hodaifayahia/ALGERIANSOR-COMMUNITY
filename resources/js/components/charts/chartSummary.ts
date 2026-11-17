import { formatNumber, intlLocale } from '@/lib/format';
import type { ChartPoint, LocaleCode } from '@/types';

/**
 * Text alternative of a chart for `aria-label` (WCAG 1.1.1): the title followed by every "label value" pair,
 * joined the way the locale writes a list (Intl.ListFormat), so no separator is hard-coded.
 */
export function chartSummary(title: string, series: ChartPoint[], locale: LocaleCode): string {
    const pairs = series.map((point) => `${point.label} ${formatNumber(point.value, locale)}`);

    if (pairs.length === 0) {
        return title;
    }

    const list = new Intl.ListFormat(intlLocale(locale), { style: 'narrow', type: 'unit' }).format(pairs);

    return `${title}: ${list}`;
}
