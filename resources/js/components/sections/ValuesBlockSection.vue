<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * The values block (contract §3.2 `values_block`): Qur'an 5:2 and the hadith of the believers as a building, in
 * Arabic (Amiri, `lang="ar"`) with the recorded translation on French and English pages.
 */
interface ValuesBlockData {
    quotes: { key: 'verse' | 'hadith'; text: string; translation: string | null }[];
}

const props = defineProps<{
    section: PublicSection<ValuesBlockData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();

const quotes = computed(() => props.section.data.quotes);
const sourceKey = (key: 'verse' | 'hadith'): string =>
    key === 'verse' ? t('landing.values_block.verse_source') : t('landing.values_block.hadith_source');
</script>

<template>
    <SectionShell :section="section" tone="sand" centered width="narrow">
        <div class="flex flex-col gap-6">
            <figure
                v-for="quote in quotes"
                :key="quote.key"
                class="relative flex flex-col gap-4 overflow-hidden rounded-card bg-white px-6 py-8 text-center shadow-soft dark:bg-ink-900"
            >
                <div class="pointer-events-none absolute inset-0 bg-zellige opacity-30" aria-hidden="true" />
                <blockquote class="relative flex flex-col gap-3">
                    <p
                        lang="ar"
                        dir="rtl"
                        class="font-display text-2xl leading-loose text-primary-900 sm:text-3xl dark:text-primary-100"
                    >
                        {{ quote.text }}
                    </p>
                    <p v-if="quote.translation" class="leading-relaxed text-ink-600 italic dark:text-ink-300">
                        {{ quote.translation }}
                    </p>
                </blockquote>
                <figcaption class="relative text-sm font-semibold text-accent-800 dark:text-accent-200">
                    {{ sourceKey(quote.key) }}
                </figcaption>
            </figure>
        </div>
    </SectionShell>
</template>
