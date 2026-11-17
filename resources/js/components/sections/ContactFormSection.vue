<script setup lang="ts">
import { computed } from 'vue';
import ContactForm from '@/components/engage/ContactForm.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicSection, SectionComponentProps } from '@/types';

/**
 * `contact_form` (Phase 3 contract §3.2, §8.1): the contact form. Data from
 * App\Support\PublicSite\Sections\Presenters\ContactFormPresenter.
 *
 * On /contact the page hero above already shows the same heading and introduction (seeded from the same copy), so
 * there the section keeps them for assistive technologies only (a visually hidden h2 naming the region).
 */
interface ContactFormData {
    categories: string[];
    message_min: number;
    message_max: number;
}

const props = defineProps<SectionComponentProps<ContactFormData>>();

const hidesHeading = computed(() => props.pageKey === 'contact');

const shellSection = computed<PublicSection<ContactFormData>>(() =>
    hidesHeading.value ? { ...props.section, eyebrow: null, heading: null, intro: null } : props.section,
);

const headingId = computed(() => `${props.section.anchor ?? props.section.id}-form-heading`);
</script>

<template>
    <SectionShell :section="shellSection" width="narrow">
        <h2 v-if="hidesHeading && section.heading" :id="headingId" class="sr-only" :lang="section.heading_lang">
            {{ section.heading }}
        </h2>
        <ContactForm
            :categories="section.data.categories"
            :message-min="section.data.message_min"
            :message-max="section.data.message_max"
        />
    </SectionShell>
</template>
