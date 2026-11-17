<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import { AccordionContent, AccordionHeader, AccordionItem, AccordionRoot, AccordionTrigger } from 'reka-ui';
import { langAttrs, type FaqItemData } from './types';

/**
 * Questions and answers as an accessible accordion (reka-ui: keyboard navigation and ARIA built in). Closed answers
 * stay in the page (`hidden="until-found"`), so they are server-rendered, indexable and found by in-page search.
 * Answers are HTML produced by SafeMarkdown on the server (raw HTML stripped, unsafe links removed), the only
 * content rendered with v-html.
 */
withDefaults(
    defineProps<{
        items: FaqItemData[];
        headingLevel?: 'h3' | 'h4';
    }>(),
    { headingLevel: 'h3' },
);
</script>

<template>
    <AccordionRoot type="multiple" :unmount-on-hide="false" class="flex flex-col gap-3">
        <AccordionItem
            v-for="item in items"
            :key="item.id"
            :value="item.id"
            class="rounded-2xl border border-sand-200 bg-white dark:border-ink-700 dark:bg-ink-900"
        >
            <AccordionHeader :as="headingLevel" class="m-0">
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
                <!-- answer_html is SafeMarkdown output (contract §3.1). -->
                <!-- eslint-disable vue/no-v-html -->
                <div
                    v-bind="langAttrs(item.answer_lang)"
                    class="flex flex-col gap-3 text-ink-700 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline dark:[&_a]:text-primary-300 [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
                    v-html="item.answer_html"
                />
                <!-- eslint-enable vue/no-v-html -->
            </AccordionContent>
        </AccordionItem>
    </AccordionRoot>
</template>
