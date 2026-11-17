<script setup lang="ts">
import { computed } from 'vue';
import { useLocale } from '@/composables/useLocale';
import { formatNumber } from '@/lib/format';
import ChartTable from './ChartTable.vue';
import { chartSummary } from './chartSummary';
import type { ChartPoint } from '@/types';

/**
 * Bar chart in plain HTML and CSS (contract §10.3): no chart library, no canvas, rendered on the server.
 * Horizontal bars grow from the start edge (logical sizes, so they mirror in Arabic); vertical bars sit on a
 * baseline. Values are printed next to their bars; the chart is one image for assistive technologies, with a
 * summary of every value as its name, and the data table is one click away.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        series: ChartPoint[];
        orientation?: 'vertical' | 'horizontal';
    }>(),
    { orientation: 'horizontal' },
);

const { locale } = useLocale();

const max = computed(() => Math.max(1, ...props.series.map((point) => point.value)));
const summary = computed(() => chartSummary(props.title, props.series, locale.value));

function share(value: number): string {
    return `${Math.max(0, (value / max.value) * 100).toFixed(2)}%`;
}
</script>

<template>
    <figure class="flex flex-col gap-4">
        <figcaption class="text-base font-semibold">{{ title }}</figcaption>

        <div v-if="orientation === 'horizontal'" role="img" :aria-label="summary" class="flex flex-col gap-3">
            <div
                v-for="point in series"
                :key="point.key"
                class="grid grid-cols-[minmax(0,9rem)_1fr_auto] items-center gap-3 text-sm sm:grid-cols-[minmax(0,12rem)_1fr_auto]"
            >
                <span class="truncate" :title="point.label" aria-hidden="true">{{ point.label }}</span>
                <span class="h-3 overflow-hidden rounded-full bg-sand-200 dark:bg-ink-800" aria-hidden="true">
                    <span
                        class="block h-full rounded-full bg-primary-600 dark:bg-primary-400"
                        :style="{ inlineSize: share(point.value) }"
                    />
                </span>
                <span class="min-w-10 text-end font-semibold tabular-nums" aria-hidden="true">
                    {{ formatNumber(point.value, locale) }}
                </span>
            </div>
        </div>

        <div
            v-else
            role="img"
            :aria-label="summary"
            class="flex h-64 items-end gap-2 border-b border-sand-300 pb-0 sm:gap-3 dark:border-ink-700"
        >
            <div v-for="point in series" :key="point.key" class="h-full min-w-0 flex-1 pt-6" aria-hidden="true">
                <div class="relative h-full">
                    <span
                        class="absolute inset-x-0 bottom-0 mx-auto block w-full max-w-12 rounded-t-lg bg-primary-600 dark:bg-primary-400"
                        :style="{ blockSize: share(point.value) }"
                    />
                    <span
                        class="absolute inset-x-0 text-center text-xs font-semibold tabular-nums"
                        :style="{ insetBlockEnd: `calc(${share(point.value)} + 0.25rem)` }"
                    >
                        {{ formatNumber(point.value, locale) }}
                    </span>
                </div>
            </div>
        </div>
        <div v-if="orientation === 'vertical'" class="flex gap-2 sm:gap-3" aria-hidden="true">
            <span
                v-for="point in series"
                :key="point.key"
                class="min-w-0 flex-1 truncate text-center text-xs text-ink-600 dark:text-ink-300"
                :title="point.label"
            >
                {{ point.label }}
            </span>
        </div>

        <ChartTable :title="title" :series="series" />
    </figure>
</template>
