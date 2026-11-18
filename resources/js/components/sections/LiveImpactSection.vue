<script setup lang="ts">
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingLink from '@/components/landing/LandingLink.vue';
import BarChart from '@/components/charts/BarChart.vue';
import LineChart from '@/components/charts/LineChart.vue';
import AnimatedCounter from '@/components/site/AnimatedCounter.vue';
import EmptyState from '@/components/site/EmptyState.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import type { ChartPoint, PublicPageKey, PublicSection } from '@/types';

/**
 * Live impact (contract §3.2 `live_impact`, §6): counters and charts computed by the platform (cached snapshot,
 * refreshed every five minutes). Without data, an honest empty state invites visitors to join.
 */
interface LiveImpactData {
    metrics: { key: string; value: number; label: string }[];
    charts: { key: string; label: string; kind: 'bar' | 'line'; series: ChartPoint[] }[];
    generated_at: string | null;
    report_href: string | null;
    join_href: string | null;
}

const props = defineProps<{
    section: PublicSection<LiveImpactData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { formatDate } = useLocale();

const data = computed(() => props.section.data);
const isEmpty = computed(() => data.value.metrics.length === 0 && data.value.charts.length === 0);
const updatedAt = computed(() =>
    data.value.generated_at ? formatDate(data.value.generated_at, { dateStyle: 'medium', timeStyle: 'short' }) : '',
);
</script>

<template>
    <SectionShell :section="section" centered>
        <div
            v-if="isEmpty"
            class="mx-auto max-w-2xl rounded-xl border border-sand-200 bg-white dark:border-ink-800 dark:bg-ink-900"
        >
            <EmptyState
                icon="chart-column-increasing"
                :text="t('landing.impact.empty_state')"
                :action="data.join_href ? { label: t('landing.actions.join'), href: data.join_href } : undefined"
            />
        </div>

        <div v-else class="flex flex-col gap-10">
            <ul v-if="data.metrics.length" class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
                <li
                    v-for="metric in data.metrics"
                    :key="metric.key"
                    class="rounded-xl border border-sand-200 bg-white p-5 text-center text-ink-900 dark:border-ink-800 dark:bg-ink-900 dark:text-sand-50"
                >
                    <AnimatedCounter :value="metric.value" :label="metric.label" />
                </li>
            </ul>

            <div v-if="data.charts.length" class="grid gap-6 lg:grid-cols-2">
                <div
                    v-for="chart in data.charts"
                    :key="chart.key"
                    class="flex flex-col gap-4 rounded-xl border border-sand-200 bg-white p-5 text-start text-ink-900 dark:border-ink-800 dark:bg-ink-900 dark:text-sand-50"
                >
                    <h3 class="font-bold text-ink-900 dark:text-sand-50">{{ chart.label }}</h3>
                    <LineChart v-if="chart.kind === 'line'" :title="chart.label" :series="chart.series" />
                    <BarChart v-else :title="chart.label" :series="chart.series" orientation="horizontal" />
                </div>
            </div>

            <div class="flex flex-col items-center gap-3 text-sm text-ink-600 dark:text-ink-300">
                <p v-if="updatedAt">{{ t('landing.impact.updated_at', { time: updatedAt }) }}</p>
                <LandingLink
                    v-if="data.report_href"
                    :href="data.report_href"
                    class="inline-flex items-center gap-2 text-base font-semibold text-primary-700 underline underline-offset-4 hover:decoration-2 dark:text-primary-300"
                >
                    {{ t('landing.impact.full_report') }}
                    <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                </LandingLink>
            </div>
        </div>
    </SectionShell>
</template>
