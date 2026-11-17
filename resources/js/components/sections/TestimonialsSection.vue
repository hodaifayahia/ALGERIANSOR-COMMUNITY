<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import TestimonialCard from '@/components/content/TestimonialCard.vue';
import type { TestimonialsData } from '@/components/content/types';
import EmptyState from '@/components/site/EmptyState.vue';
import ScrollCarousel from '@/components/site/ScrollCarousel.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * Testimonials (contract §3.2): approved testimonials published with their authors' consent, in a keyboard-accessible
 * carousel, with the note on consent; an honest empty state until there are some.
 */
defineProps<{
    section: PublicSection<TestimonialsData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <ScrollCarousel
            v-if="section.data.items.length > 0"
            :label="section.heading ?? t('content.testimonials.label')"
            :items="section.data.items"
            slide-class="w-[85%] max-w-md sm:w-96"
        >
            <template #item="{ item }">
                <div class="h-full">
                    <TestimonialCard :item="item" />
                </div>
            </template>
        </ScrollCarousel>
        <EmptyState v-else icon="messages-square" :text="t('content.testimonials.empty_state')" />
        <p
            v-if="section.data.show_consent_note && section.data.items.length > 0"
            class="mt-6 text-sm text-ink-600 dark:text-ink-300"
        >
            {{ t('content.testimonials.consent_note') }}
        </p>
    </SectionShell>
</template>
