<script setup lang="ts">
import NewsletterForm from '@/components/engage/NewsletterForm.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `newsletter_signup` (Phase 3 contract §3.2, §8.2): the newsletter form, addable on any page. Data from
 * App\Support\PublicSite\Sections\Presenters\NewsletterSignupPresenter.
 */
defineProps<
    SectionComponentProps<{
        source: string;
        pending_days: number;
    }>
>();
</script>

<template>
    <SectionShell :section="section" tone="sand" width="narrow">
        <NewsletterForm :source="section.data.source" :pending-days="section.data.pending_days" />
    </SectionShell>
</template>
