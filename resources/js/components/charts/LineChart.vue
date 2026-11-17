<script setup lang="ts">
import { computed } from 'vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import ChartTable from './ChartTable.vue';
import { chartSummary } from './chartSummary';
import type { ChartPoint } from '@/types';

/**
 * Line and area chart as inline SVG (contract §10.3), rendered on the server. The series runs in reading
 * direction (the drawing is mirrored in Arabic, so the first point sits at the start edge, like the labels under
 * it). The axis labels are HTML text; the chart is one image for assistive technologies, with a summary of every
 * value as its name, and the data table is one click away.
 */
const props = defineProps<{
    title: string;
    series: ChartPoint[];
}>();

const WIDTH = 100;
const HEIGHT = 40;

const { locale } = useLocale();

const max = computed(() => Math.max(1, ...props.series.map((point) => point.value)));
const summary = computed(() => chartSummary(props.title, props.series, locale.value));

const coordinates = computed(() => {
    const step = props.series.length > 1 ? WIDTH / (props.series.length - 1) : 0;

    return props.series.map((point, index) => ({
        x: props.series.length > 1 ? index * step : WIDTH / 2,
        y: HEIGHT - (Math.max(0, point.value) / max.value) * (HEIGHT - 2),
    }));
});

const linePath = computed(() =>
    coordinates.value.map(({ x, y }, index) => `${index === 0 ? 'M' : 'L'}${x.toFixed(2)},${y.toFixed(2)}`).join(' '),
);

const areaPath = computed(() => {
    if (coordinates.value.length === 0) {
        return '';
    }

    const first = coordinates.value[0];
    const last = coordinates.value[coordinates.value.length - 1];

    return `${linePath.value} L${last.x.toFixed(2)},${HEIGHT} L${first.x.toFixed(2)},${HEIGHT} Z`;
});

/** First, middle and last labels, so long series stay readable on phones. */
const axisLabels = computed(() => {
    const count = props.series.length;

    if (count <= 3) {
        return props.series;
    }

    return [props.series[0], props.series[Math.floor((count - 1) / 2)], props.series[count - 1]];
});
</script>

<template>
    <figure class="flex flex-col gap-4">
        <figcaption class="text-base font-semibold">{{ title }}</figcaption>

        <div role="img" :aria-label="summary" class="flex gap-3">
            <div
                class="flex flex-col justify-between py-0.5 text-end text-xs text-ink-600 tabular-nums dark:text-ink-300"
                aria-hidden="true"
            >
                <span>{{ formatNumber(max, locale) }}</span>
                <span>{{ formatNumber(0, locale) }}</span>
            </div>
            <div class="flex min-w-0 flex-1 flex-col gap-2" aria-hidden="true">
                <svg
                    :viewBox="`0 0 ${WIDTH} ${HEIGHT}`"
                    preserveAspectRatio="none"
                    :class="cn('h-48 w-full overflow-visible sm:h-56', mirrorClass)"
                    focusable="false"
                >
                    <line
                        v-for="ratio in [0, 0.5, 1]"
                        :key="ratio"
                        x1="0"
                        :x2="WIDTH"
                        :y1="HEIGHT - ratio * (HEIGHT - 2)"
                        :y2="HEIGHT - ratio * (HEIGHT - 2)"
                        class="stroke-sand-300 dark:stroke-ink-700"
                        stroke-width="1"
                        vector-effect="non-scaling-stroke"
                    />
                    <path :d="areaPath" class="fill-primary-600/15 dark:fill-primary-400/20" />
                    <path
                        :d="linePath"
                        fill="none"
                        class="stroke-primary-600 dark:stroke-primary-400"
                        stroke-width="2.5"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                        vector-effect="non-scaling-stroke"
                    />
                </svg>
                <div class="flex justify-between gap-2 text-xs text-ink-600 dark:text-ink-300">
                    <span v-for="point in axisLabels" :key="point.key" class="truncate">{{ point.label }}</span>
                </div>
            </div>
        </div>

        <ChartTable :title="title" :series="series" />
    </figure>
</template>
