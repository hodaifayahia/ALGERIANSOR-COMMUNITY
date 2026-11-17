<script setup lang="ts">
import { computed } from 'vue';
import { langAttrs, type AsrConceptData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `asr_concept` (/about): Algerian Social Responsibility explained simply, as numbered steps (learn it, live it,
 * prove it).
 */
const props = defineProps<SectionComponentProps<AsrConceptData>>();

const items = computed(() => props.section.data.items);
</script>

<template>
    <SectionShell :section="section">
        <ol class="grid gap-6 md:grid-cols-3">
            <li
                v-for="(item, index) in items"
                :key="item.key"
                class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
            >
                <span
                    class="inline-flex size-10 items-center justify-center rounded-full bg-primary-600 text-lg font-bold text-white tabular-nums"
                    aria-hidden="true"
                >
                    {{ index + 1 }}
                </span>
                <h3 v-bind="langAttrs(item.title_lang)" class="text-xl font-semibold text-ink-900 dark:text-sand-50">
                    {{ item.title }}
                </h3>
                <p
                    v-if="item.text"
                    v-bind="langAttrs(item.text_lang)"
                    class="leading-relaxed text-ink-700 dark:text-ink-200"
                >
                    {{ item.text }}
                </p>
            </li>
        </ol>
    </SectionShell>
</template>
