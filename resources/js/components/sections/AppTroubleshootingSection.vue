<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { AccordionContent, AccordionHeader, AccordionItem, AccordionRoot, AccordionTrigger } from 'reka-ui';
import { computed } from 'vue';
import { langAttrs, type AppTroubleshootingData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `app_troubleshooting` (/app): common problems and their fixes as an accessible accordion (reka-ui: keyboard and
 * ARIA built in). Closed answers stay in the page, so they are server-rendered and found by in-page search.
 */
const props = defineProps<SectionComponentProps<AppTroubleshootingData>>();

const items = computed(() => props.section.data.items);
</script>

<template>
    <SectionShell :section="section" width="narrow">
        <AccordionRoot type="multiple" :unmount-on-hide="false" class="flex flex-col gap-3">
            <AccordionItem
                v-for="item in items"
                :key="item.key"
                :value="item.key"
                class="rounded-2xl border border-sand-200 bg-white dark:border-ink-700 dark:bg-ink-900"
            >
                <AccordionHeader as="h3" class="m-0">
                    <AccordionTrigger
                        class="group flex min-h-12 w-full items-center justify-between gap-4 rounded-2xl px-5 py-4 text-start font-semibold text-ink-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-sand-50"
                    >
                        <span v-bind="langAttrs(item.question_lang)">{{ item.question }}</span>
                        <ChevronDown
                            class="size-5 shrink-0 transition-transform group-data-[state=open]:rotate-180 motion-reduce:transition-none"
                            aria-hidden="true"
                        />
                    </AccordionTrigger>
                </AccordionHeader>
                <AccordionContent class="px-5 pb-5">
                    <p v-bind="langAttrs(item.answer_lang)" class="leading-relaxed text-ink-700 dark:text-ink-200">
                        {{ item.answer }}
                    </p>
                </AccordionContent>
            </AccordionItem>
        </AccordionRoot>
    </SectionShell>
</template>
