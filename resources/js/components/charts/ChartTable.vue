<script setup lang="ts">
import { Table } from '@lucide/vue';
import { ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import { useLocale } from '@/composables/useLocale';
import { formatNumber } from '@/lib/format';
import type { ChartPoint } from '@/types';

/**
 * The data of a chart as an accessible table, behind a disclosure button (`ui.show_table` / `ui.hide_table`), shared
 * by BarChart and LineChart (contract §10.3).
 */
defineProps<{
    title: string;
    series: ChartPoint[];
}>();

const { t } = useI18n();
const { locale } = useLocale();
const open = ref(false);
const tableId = useId();
</script>

<template>
    <div class="flex flex-col gap-3">
        <button
            type="button"
            :aria-expanded="open"
            :aria-controls="tableId"
            class="inline-flex min-h-9 w-fit items-center gap-2 rounded-full px-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            @click="open = !open"
        >
            <Table class="size-4" aria-hidden="true" />
            {{ open ? t('ui.hide_table') : t('ui.show_table') }}
        </button>
        <div v-show="open" :id="tableId" class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <caption class="sr-only">
                    {{
                        title
                    }}
                </caption>
                <thead>
                    <tr class="border-b border-sand-200 dark:border-ink-700">
                        <th scope="col" class="py-2 pe-4 text-start font-semibold">{{ t('ui.chart_category') }}</th>
                        <th scope="col" class="py-2 text-end font-semibold">{{ t('ui.chart_value') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="point in series"
                        :key="point.key"
                        class="border-b border-sand-100 last:border-0 dark:border-ink-800"
                    >
                        <th scope="row" class="py-2 pe-4 text-start font-normal">{{ point.label }}</th>
                        <td class="py-2 text-end tabular-nums">{{ formatNumber(point.value, locale) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
