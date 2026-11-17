import { usePreferredReducedMotion } from '@vueuse/core';
import { computed, type ComputedRef, type Directive } from 'vue';

/**
 * Whether the visitor asked the operating system to reduce motion. Read at the time of the call: false during
 * server rendering (nothing moves there anyway).
 */
export function prefersReducedMotion(): boolean {
    return typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

const observers = new WeakMap<HTMLElement, IntersectionObserver>();

/**
 * `v-reveal`: fades and lifts an element in when it first scrolls into view (CSS in resources/css/app.css).
 *
 * Progressive enhancement only: the server-rendered markup is always visible; after hydration the directive hides
 * the element only when it is still below the fold, motion is allowed and IntersectionObserver exists, so content
 * already on screen never blinks and a visitor without JavaScript sees everything.
 */
export const vReveal: Directive<HTMLElement> = {
    mounted(element) {
        if (prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
            return;
        }

        if (element.getBoundingClientRect().top < window.innerHeight) {
            return;
        }

        element.classList.add('asr-reveal');

        const observer = new IntersectionObserver(
            (entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    element.classList.add('asr-revealed');
                    observer.disconnect();
                    observers.delete(element);
                }
            },
            { rootMargin: '0px 0px -8% 0px' },
        );

        observer.observe(element);
        observers.set(element, observer);
    },
    unmounted(element) {
        observers.get(element)?.disconnect();
        observers.delete(element);
    },
};

/**
 * Motion preferences of the visitor (contract §10.3, §10.7): `reducedMotion` follows `prefers-reduced-motion`
 * reactively (false on the server), `reveal` is the `v-reveal` directive.
 */
export function useMotion(): { reducedMotion: ComputedRef<boolean>; reveal: Directive<HTMLElement> } {
    const preference = usePreferredReducedMotion();
    const reducedMotion = computed(() => preference.value === 'reduce');

    return { reducedMotion, reveal: vReveal };
}
