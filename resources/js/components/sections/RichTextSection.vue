<script setup lang="ts">
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import SectionShell from '@/components/site/SectionShell.vue';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * Free text (contract §3.2 `rich_text`). `html` is the output of SafeMarkdown on the server (raw HTML stripped,
 * unsafe links removed): the only value this component renders with v-html (§3.1).
 */
const props = defineProps<{
    section: PublicSection<{ html: string; lang?: LocaleCode }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const data = computed(() => props.section.data);
</script>

<template>
    <SectionShell :section="section" width="narrow">
        <!-- eslint-disable vue/no-v-html -- SafeMarkdown output (contract §3.1, P3-N) -->
        <div
            v-bind="langAttrs(data.lang)"
            class="flex flex-col gap-4 text-lg leading-relaxed text-ink-700 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline [&_a]:underline-offset-4 dark:[&_a]:text-primary-300 [&_li]:ms-6 [&_ol]:list-decimal [&_strong]:text-ink-900 dark:[&_strong]:text-sand-50 [&_ul]:list-disc"
            v-html="data.html"
        />
        <!-- eslint-enable vue/no-v-html -->
    </SectionShell>
</template>
