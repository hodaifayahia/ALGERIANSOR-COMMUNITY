<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FaqAccordion from '@/components/content/FaqAccordion.vue';
import type { FaqData } from '@/components/content/types';
import EmptyState from '@/components/site/EmptyState.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * Frequently asked questions (contract §3.2), grouped by category with an anchor per group (`#faq-<category>`); a
 * single category is shown without its group heading. Ends with the link to the contact page.
 */
defineProps<{
    section: PublicSection<FaqData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <SectionShell :section="section" width="narrow">
        <template v-if="section.data.groups.length > 1">
            <div class="flex flex-col gap-10">
                <section
                    v-for="group in section.data.groups"
                    :id="group.anchor"
                    :key="group.category"
                    :aria-labelledby="`${group.anchor}-heading`"
                    class="flex scroll-mt-24 flex-col gap-4"
                >
                    <h3 :id="`${group.anchor}-heading`" class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                        {{ t(`content.faq.groups.${group.category}`) }}
                    </h3>
                    <FaqAccordion :items="group.items" heading-level="h4" />
                </section>
            </div>
        </template>
        <div v-else-if="section.data.groups.length === 1" :id="section.data.groups[0].anchor" class="scroll-mt-24">
            <FaqAccordion :items="section.data.groups[0].items" />
        </div>
        <EmptyState
            v-else
            icon="circle-help"
            :text="t('content.faq.empty_state')"
            :action="
                section.data.more_href ? { label: t('content.faq.contact'), href: section.data.more_href } : undefined
            "
        />
        <template v-if="section.data.more_href && section.data.groups.length > 0" #actions>
            <Link
                :href="section.data.more_href"
                class="inline-flex min-h-6 items-center font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ t('content.faq.more') }}
            </Link>
        </template>
    </SectionShell>
</template>
