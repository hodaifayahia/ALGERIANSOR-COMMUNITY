import { computed } from 'vue';
import { useLocale } from './useLocale';

/**
 * Text direction of the current locale. Directional icons (arrows, chevrons) get `mirrorClass` so they point the
 * right way in Arabic: `rtl:` targets right-to-left documents in Tailwind v4.
 */
export const mirrorClass = 'rtl:-scale-x-100';

export function useDirection() {
    const { direction } = useLocale();

    const isRtl = computed(() => direction.value === 'rtl');

    return { direction, isRtl, mirrorClass };
}
