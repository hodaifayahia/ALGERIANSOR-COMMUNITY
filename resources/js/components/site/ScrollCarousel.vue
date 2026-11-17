<script setup lang="ts" generic="TItem">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { mirrorClass } from '@/composables/useDirection';
import { prefersReducedMotion } from '@/composables/useMotion';
import { cn } from '@/lib/utils';

/**
 * Accessible horizontal carousel (contract §10.3, WAI-ARIA carousel pattern), never auto-rotating.
 *
 * - CSS scroll-snap list: touch swipe and trackpad scrolling are native (no script needed), and every slide is in
 *   the server-rendered markup.
 * - Previous / next buttons (icons mirrored in Arabic), arrow keys, Home and End on the focusable track; the visible
 *   slide is announced in a polite live region after a button or key press. At the ends the buttons are marked
 *   unavailable with `aria-disabled` (never `disabled`, which would drop keyboard focus to the page body) and do
 *   nothing; a step past either end neither scrolls nor announces a slide that does not exist.
 * - Region `aria-roledescription="carousel"`, slides `role="group"` + `aria-roledescription="slide"` labelled
 *   "n of m" (`ui.slide_status`).
 *
 * `slideClass` sets the slide width (default: most of the width on phones, two then three slides on wider screens).
 */
const props = withDefaults(
    defineProps<{
        label: string;
        items: TItem[];
        slideClass?: string;
    }>(),
    {
        slideClass: 'w-[85%] sm:w-[calc(50%-0.5rem)] lg:w-[calc(33.333%-0.667rem)]',
    },
);

defineSlots<{
    item(props: { item: TItem; index: number }): unknown;
}>();

const { t } = useI18n();
const trackId = useId();
const track = useTemplateRef<HTMLUListElement>('track');

const current = ref(0);
const atStart = ref(true);
const atEnd = ref(false);
const announcement = ref('');

const total = computed(() => props.items.length);

let observer: IntersectionObserver | null = null;
const visible = new Set<number>();

function slides(): HTMLElement[] {
    return track.value ? Array.from(track.value.children as HTMLCollectionOf<HTMLElement>) : [];
}

function updateEnds(): void {
    if (visible.size === 0) {
        return;
    }

    const indexes = [...visible];

    current.value = Math.min(...indexes);
    atStart.value = visible.has(0);
    atEnd.value = visible.has(total.value - 1);
}

function goTo(index: number, announce = true): void {
    const clamped = Math.max(0, Math.min(index, total.value - 1));
    const target = slides()[clamped];

    if (clamped !== index || !target || !track.value) {
        return;
    }

    // Scrolls the track only (never the page), in either reading direction.
    const trackBox = track.value.getBoundingClientRect();
    const targetBox = target.getBoundingClientRect();
    const isRtl = getComputedStyle(track.value).direction === 'rtl';
    const offset = isRtl ? targetBox.right - trackBox.right : targetBox.left - trackBox.left;

    track.value.scrollBy({ left: offset, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });

    if (announce) {
        announcement.value = t('ui.slide_status', { current: clamped + 1, total: total.value });
    }
}

function previous(): void {
    if (atStart.value) {
        return;
    }

    goTo(current.value - 1);
}

function next(): void {
    if (atEnd.value) {
        return;
    }

    goTo(current.value + 1);
}

function onKeydown(event: KeyboardEvent): void {
    if (event.target !== track.value) {
        return;
    }

    const isRtl = track.value ? getComputedStyle(track.value).direction === 'rtl' : false;
    const forward = isRtl ? 'ArrowLeft' : 'ArrowRight';
    const backward = isRtl ? 'ArrowRight' : 'ArrowLeft';

    const actions: Record<string, () => void> = {
        [forward]: next,
        [backward]: previous,
        Home: () => goTo(0),
        End: () => goTo(total.value - 1),
    };

    const action = actions[event.key];

    if (action) {
        event.preventDefault();
        action();
    }
}

onMounted(() => {
    if (!track.value || typeof IntersectionObserver === 'undefined') {
        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                const index = slides().indexOf(entry.target as HTMLElement);

                if (entry.isIntersecting) {
                    visible.add(index);
                } else {
                    visible.delete(index);
                }
            }

            updateEnds();
        },
        { root: track.value, threshold: 0.6 },
    );

    slides().forEach((slide) => observer?.observe(slide));
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <div role="region" :aria-roledescription="t('ui.carousel')" :aria-label="label" class="flex flex-col gap-4">
        <ul
            :id="trackId"
            ref="track"
            tabindex="0"
            :aria-label="label"
            class="flex snap-x snap-mandatory scrollbar-thin gap-4 overflow-x-auto overscroll-x-contain pb-3 focus-visible:outline-offset-4"
            @keydown="onKeydown"
        >
            <li
                v-for="(item, index) in items"
                :key="index"
                role="group"
                :aria-roledescription="t('ui.slide')"
                :aria-label="t('ui.slide_status', { current: index + 1, total })"
                :class="cn('shrink-0 snap-start', props.slideClass)"
            >
                <slot name="item" :item="item" :index="index" />
            </li>
        </ul>

        <div v-if="total > 1" class="flex items-center justify-end gap-2">
            <button
                type="button"
                :aria-controls="trackId"
                :aria-label="t('ui.previous')"
                :aria-disabled="atStart ? 'true' : undefined"
                class="inline-flex size-11 items-center justify-center rounded-full border border-sand-300 bg-white text-ink-800 transition-colors hover:bg-sand-100 aria-disabled:cursor-not-allowed aria-disabled:opacity-40 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800"
                @click="previous"
            >
                <ChevronLeft :class="cn('size-5', mirrorClass)" aria-hidden="true" />
            </button>
            <button
                type="button"
                :aria-controls="trackId"
                :aria-label="t('ui.next')"
                :aria-disabled="atEnd ? 'true' : undefined"
                class="inline-flex size-11 items-center justify-center rounded-full border border-sand-300 bg-white text-ink-800 transition-colors hover:bg-sand-100 aria-disabled:cursor-not-allowed aria-disabled:opacity-40 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800"
                @click="next"
            >
                <ChevronRight :class="cn('size-5', mirrorClass)" aria-hidden="true" />
            </button>
        </div>

        <p class="sr-only" aria-live="polite" aria-atomic="true">{{ announcement }}</p>
    </div>
</template>
