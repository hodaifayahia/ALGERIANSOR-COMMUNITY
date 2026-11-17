<script setup lang="ts">
import { FileText } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type ImpactReportsData } from '@/components/pages/types';
import EmptyState from '@/components/site/EmptyState.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { formatFileSize } from '@/lib/format';
import type { SectionComponentProps } from '@/types';

/**
 * `impact_reports` (/impact): the annual reports to download (PDF), newest year first. Without a report (when the
 * section is set to explain itself), an honest note on when the first report comes.
 */
const props = defineProps<SectionComponentProps<ImpactReportsData>>();
const { t, locale } = useI18n();

const reports = computed(() => props.section.data.reports ?? []);
</script>

<template>
    <SectionShell :section="section">
        <ul v-if="reports.length > 0" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="report in reports"
                :key="report.id"
                class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
            >
                <FileText class="size-8 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                <h3 v-bind="langAttrs(report.title_lang)" class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                    {{ report.title }}
                </h3>
                <p v-if="report.year" class="text-sm text-ink-500 dark:text-ink-400">{{ report.year }}</p>
                <a
                    :href="report.url"
                    class="mt-auto inline-flex items-center gap-2 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                    target="_blank"
                    rel="noopener"
                >
                    {{ t('pages.reports.download') }}
                    <span class="text-sm font-normal text-ink-500 dark:text-ink-400">
                        ({{ formatFileSize(report.size_bytes, locale) }})
                    </span>
                </a>
            </li>
        </ul>
        <EmptyState v-else icon="file-text" :text="t('pages.reports.empty')" />
    </SectionShell>
</template>
