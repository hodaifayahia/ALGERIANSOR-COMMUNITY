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
                class="flex flex-col gap-4 rounded-xl border border-sand-200 bg-white px-6 py-8 text-center dark:border-ink-800 dark:bg-ink-900"
            >
                <blockquote class="flex flex-col gap-3">
                    <p
                        lang="ar"
                        dir="rtl"
                        class="text-2xl leading-loose font-semibold text-ink-900 sm:text-3xl dark:text-sand-50"
                    >
                        {{ quote.text }}
                    </p>
                    <p v-if="quote.translation" class="leading-relaxed text-ink-600 italic dark:text-ink-300">
                        {{ quote.translation }}
                    </p>
                </blockquote>
                <figcaption class="text-sm font-semibold text-primary-700 dark:text-primary-300">
                    {{ sourceKey(quote.key) }}
                </figcaption>
            </figure>
        </div>
    </SectionShell>
</template>
