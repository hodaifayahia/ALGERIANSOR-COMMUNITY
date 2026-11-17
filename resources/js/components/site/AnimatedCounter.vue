<script setup lang="ts">
import { transition, TransitionPresets } from '@vueuse/core';
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import { useLocale } from '@/composables/useLocale';
import { prefersReducedMotion } from '@/composables/useMotion';
import { formatCompact, formatNumber } from '@/lib/format';

/**
 * A public number with its label (contract §10.3).
 *
 * The server renders the final value. After hydration, when the number is still below the fold and motion is
 * allowed, it counts up from 0 the first time it scrolls into view (at most one second, tabular figures, so the
 * width stays stable). Assistive technologies read the final value only (the moving digits are `aria-hidden`).
 * A later change of `value` (live counters, Phase 5) animates from the old number to the new one.
 */
const props = withDefaults(
    defineProps<{
        value: number;
        label: string;
        format?: 'number' | 'compact';
    }>(),
    { format: 'number' },
);

const DURATION_MS = 1000;

const { locale } = useLocale();
const root = useTemplateRef<HTMLElement>('root');
const shown = ref(props.value);

let observer: IntersectionObserver | null = null;
let animationId = 0;

function formatValue(value: number): string {
    return props.format === 'compact' ? formatCompact(value, locale.value) : formatNumber(value, locale.value);
}

const finalText = computed(() => formatValue(props.value));
const shownText = computed(() => formatValue(Math.round(shown.value)));

function animate(from: number, to: number): void {
    if (prefersReducedMotion() || from === to) {
        shown.value = to;

        return;
    }

    const id = ++animationId;

    void transition(shown, from, to, {
        duration: DURATION_MS,
        easing: TransitionPresets.easeOutCubic,
        abort: () => id !== animationId,
    });
}

onMounted(() => {
    const element = root.value;

    if (!element || prefersReducedMotion() || typeof IntersectionObserver === 'undefined') {
        return;
    }

    if (element.getBoundingClientRect().top < window.innerHeight) {
        return;
    }

    shown.value = 0;

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer?.disconnect();
                observer = null;
                animate(0, props.value);
            }
        },
        { threshold: 0.5 },
    );

    observer.observe(element);
});

watch(
    () => props.value,
    (value, previous) => {
        if (observer === null) {
            animate(previous, value);
        }
    },
);

onBeforeUnmount(() => {
    observer?.disconnect();
    animationId++;
});
</script>

<template>
    <div ref="root" class="flex flex-col gap-1">
        <span class="text-3xl font-bold tabular-nums sm:text-4xl">
            <span aria-hidden="true">{{ shownText }}</span>
            <span class="sr-only">{{ finalText }}</span>
        </span>
        <span class="text-sm font-medium">{{ label }}</span>
    </div>
</template>
