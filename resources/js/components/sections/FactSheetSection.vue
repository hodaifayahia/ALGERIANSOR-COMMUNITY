<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { FileText } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { FactSheetSectionData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import { formatDate } from '@/lib/format';
import type { PublicSection, SectionComponentProps } from '@/types';

/**
 * `fact_sheet` (/media-kit): the link to the printable fact sheet (P3-J). `{date}` in the introduction becomes the
 * date of the live figures the sheet is generated from.
 */
const props = defineProps<SectionComponentProps<FactSheetSectionData>>();
const { t, locale } = useI18n();

const generatedAt = computed(() => formatDate(props.section.data.generated_at, locale.value));

const shellSection = computed<PublicSection<FactSheetSectionData>>(() => ({
    ...props.section,
    intro: props.section.intro ? props.section.intro.replaceAll('{date}', generatedAt.value) : null,
}));
</script>

<template>
    <SectionShell :section="shellSection" tone="sand">
        <Link
            :href="section.data.url"
            class="inline-flex h-12 items-center gap-2 rounded-control bg-primary-600 px-6 font-semibold text-white shadow-soft hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
        >
            <FileText class="size-5" aria-hidden="true" />
            {{ t('pages.fact_sheet.open') }}
        </Link>
    </SectionShell>
</template>
