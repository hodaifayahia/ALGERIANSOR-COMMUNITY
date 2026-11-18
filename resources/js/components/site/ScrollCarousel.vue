<script setup lang="ts" generic="TItem">
import { Pause, Play } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

/**
 * Infinite horizontal showcase (contract §10.3): the slides loop continuously instead of a horizontal scroller.
 *
 * - Shares the marquee CSS of resources/css/app.css (`asr-marquee*`): the track holds identical copies side by side
 *   and moves by half its width, towards the start in left-to-right pages and towards the end in Arabic.
 * - The first copy is the real list; every other copy is `aria-hidden` and `inert`, so assistive technologies and
 *   the keyboard meet each slide once. Short lists are repeated so the loop never shows an empty gap.
 * - Pauses on hover and keyboard focus, with a visible pause / play button (WCAG 2.2.2). Under
 *   `prefers-reduced-motion` it becomes a static wrapped grid and the copies and the button are hidden.
 * - Region `aria-roledescription="carousel"`, slides `role="group"` + `aria-roledescription="slide"` labelled
 *   "n of m" (`ui.slide_status`).
 *
 * `slideClass` sets the slide width; it must be a fixed width (a percentage has no meaning in a looping track).
 */
const props = withDefaults(
    defineProps<{
        label: string;
        items: TItem[];
        slideClass?: string;
        secondsPerSlide?: number;
    }>(),
    {
        slideClass: 'w-72 sm:w-80',
        secondsPerSlide: 6,
    },
);

defineSlots<{
    item(props: { item: TItem; index: number }): unknown;
}>();

/** Each half of the track holds at least this many slides, so it is wider than the viewport. */
const MIN_SLIDES_PER_HALF = 6;

const { t } = useI18n();
const paused = ref(false);

const total = computed(() => props.items.length);

/** An even number of copies, so the two halves of the track are identical and the loop is seamless. */
const copies = computed(() => {
    const perHalf = Math.max(1, Math.ceil(MIN_SLIDES_PER_HALF / Math.max(1, total.value)));

    return Array.from({ length: perHalf * 2 }, (_, copy) => copy);
});

/** One half of the track passes in this time: the same speed per slide whatever the number of slides. */
const duration = computed(() => `${Math.max(20, (total.value * copies.value.length * props.secondsPerSlide) / 2)}s`);
</script>

<template>
    <div
        role="region"
        :aria-roledescription="t('ui.carousel')"
        :aria-label="label"
        class="asr-marquee flex min-w-0 flex-col gap-4"
        :data-paused="String(paused)"
        :style="{ '--asr-marquee-duration': duration }"
    >
        <div class="asr-marquee-viewport overflow-hidden mask-x-from-90% py-1">
            <div class="asr-marquee-track flex w-max">
                <ul
                    v-for="copy in copies"
                    :key="copy"
                    :aria-label="copy === 0 ? label : undefined"
                    :aria-hidden="copy === 0 ? undefined : 'true'"
                    :inert="copy !== 0 || undefined"
                    class="asr-marquee-copy flex shrink-0 items-stretch gap-4 pe-4"
                >
                    <li
                        v-for="(item, index) in items"
                        :key="index"
                        role="group"
                        :aria-roledescription="t('ui.slide')"
                        :aria-label="t('ui.slide_status', { current: index + 1, total })"
                        :class="cn('shrink-0', props.slideClass)"
                    >
                        <slot name="item" :item="item" :index="index" />
                    </li>
                </ul>
            </div>
        </div>

        <button
            type="button"
            class="asr-marquee-toggle inline-flex h-9 items-center gap-2 self-center rounded-full border border-sand-300 bg-white px-3 text-sm font-medium text-ink-800 hover:bg-sand-100 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800"
            @click="paused = !paused"
        >
            <Play v-if="paused" class="size-4" aria-hidden="true" />
            <Pause v-else class="size-4" aria-hidden="true" />
            {{ paused ? t('ui.resume_motion') : t('ui.pause_motion') }}
        </button>
    </div>
</template>
