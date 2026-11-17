<script setup lang="ts">
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * What taking part brings an audience (contract §3.2 `benefits`).
 */
interface Benefit {
    key: string;
    icon: string;
    title: string;
    text: string | null;
    text_lang?: LocaleCode;
}

const props = defineProps<{
    section: PublicSection<{ items: Benefit[] }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const items = computed(() => props.section.data.items);
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <ul class="grid gap-5 sm:grid-cols-2">
            <li
                v-for="item in items"
                :key="item.key"
                class="flex gap-4 rounded-card bg-white p-6 shadow-soft dark:bg-ink-900"
            >
                <IconBadge :name="item.icon" tone="accent" class="shrink-0" />
                <div class="flex flex-col gap-2">
                    <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ item.title }}</h3>
                    <p
                        v-if="item.text"
                        v-bind="langAttrs(item.text_lang)"
                        class="leading-relaxed text-ink-600 dark:text-ink-300"
                    >
                        {{ item.text }}
                    </p>
                </div>
            </li>
        </ul>
    </SectionShell>
</template>
