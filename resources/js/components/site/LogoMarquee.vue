<script setup lang="ts">
import { Pause, Play } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { cn, readableTextColor } from '@/lib/utils';
import ResponsiveImage from './ResponsiveImage.vue';
import type { ImageSource, LocaleCode } from '@/types';

/**
 * Partner logos (contract §10.3). From `MIN_MOVING_ITEMS` logos on, a slow marquee: the track holds the list and an
 * `aria-hidden`, `inert` copy (so assistive technologies and the keyboard meet every logo once), pauses on hover
 * and keyboard focus, and has a visible pause / play button (WCAG 2.2.2). Under `prefers-reduced-motion` the CSS
 * (resources/css/app.css) turns it into a static wrapped grid and hides the copy and the button. Fewer logos are
 * always shown as a static grid.
 *
 * A logo without an image shows a monogram tile in the partner's colour, with readable text on it. A name that fell
 * back to another language (`name_lang`) carries its `lang` and `dir` (contract §10.7).
 */
const props = defineProps<{
    label: string;
    items: {
        name: string;
        name_lang?: LocaleCode | null;
        logo: ImageSource | null;
        monogram: string;
        color: string;
        url: string | null;
    }[];
}>();

const MIN_MOVING_ITEMS = 6;

const { t } = useI18n();
const paused = ref(false);

const moving = computed(() => props.items.length >= MIN_MOVING_ITEMS);

/** About 4 seconds per logo, so the speed stays the same whatever the number of partners. */
const duration = computed(() => `${Math.max(30, props.items.length * 4)}s`);

const copies = computed(() => (moving.value ? [false, true] : [false]));

function direction(lang: LocaleCode | null | undefined): 'rtl' | 'ltr' | undefined {
    if (!lang) {
        return undefined;
    }

    return lang === 'ar' ? 'rtl' : 'ltr';
}
</script>

<template>
    <div
        :class="cn('flex flex-col gap-4', moving ? 'asr-marquee' : '')"
        :data-paused="moving ? String(paused) : undefined"
        :style="moving ? { '--asr-marquee-duration': duration } : undefined"
    >
        <div
            :class="
                moving
                    ? 'asr-marquee-viewport overflow-hidden mask-x-from-90%'
                    : 'flex flex-wrap items-center justify-center'
            "
        >
            <div :class="moving ? 'asr-marquee-track flex w-max' : 'contents'">
                <ul
                    v-for="isCopy in copies"
                    :key="String(isCopy)"
                    :aria-label="isCopy ? undefined : label"
                    :aria-hidden="isCopy ? 'true' : undefined"
                    :inert="isCopy || undefined"
                    :class="
                        cn(
                            'asr-marquee-copy flex items-center gap-x-10 gap-y-6',
                            moving ? 'shrink-0 pe-10' : 'flex-wrap justify-center',
                        )
                    "
                >
                    <li v-for="item in items" :key="item.name" class="shrink-0">
                        <component
                            :is="item.url ? 'a' : 'span'"
                            :href="item.url ?? undefined"
                            :target="item.url ? '_blank' : undefined"
                            :rel="item.url ? 'noopener noreferrer' : undefined"
                            class="flex h-16 min-w-24 items-center justify-center gap-3 rounded-xl px-2 text-ink-700 transition-opacity hover:opacity-80 dark:text-sand-200"
                        >
                            <span
                                v-if="item.logo"
                                class="flex h-12 items-center rounded-lg dark:bg-white dark:px-2 dark:py-1"
                            >
                                <ResponsiveImage
                                    :image="item.logo"
                                    sizes="160px"
                                    img-class="h-10 w-auto max-w-40 object-contain"
                                />
                            </span>
                            <span
                                v-else
                                class="flex size-12 shrink-0 items-center justify-center rounded-xl text-base font-bold"
                                :style="{ backgroundColor: item.color, color: readableTextColor(item.color) }"
                                aria-hidden="true"
                            >
                                {{ item.monogram }}
                            </span>
                            <span
                                :lang="item.name_lang ?? undefined"
                                :dir="direction(item.name_lang)"
                                :class="item.logo ? 'sr-only' : 'max-w-40 text-sm font-medium'"
                                >{{ item.name }}</span
                            >
                            <span v-if="item.url" class="sr-only">{{ t('app.new_tab') }}</span>
                        </component>
                    </li>
                </ul>
            </div>
        </div>

        <button
            v-if="moving"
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
