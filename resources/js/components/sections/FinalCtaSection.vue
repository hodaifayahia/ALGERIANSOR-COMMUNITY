<script setup lang="ts">
import { ArrowRight, Mail, Smartphone } from '@lucide/vue';
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import LandingButton from '@/components/landing/LandingButton.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * The closing invitation (contract §3.2 `final_cta`) on every page: a text, the main button and either the page's
 * second button or the app and contact buttons. Buttons send their conversion event with the placement `final_cta`.
 */
interface FinalCtaData {
    text: string | null;
    text_lang?: LocaleCode;
    join: string | null;
    primary_href: string | null;
    secondary_label: string | null;
    secondary_href: string | null;
    download: string | null;
    app_href: string | null;
    app_status: 'available' | 'prerelease';
    contact: string | null;
    contact_href: string | null;
}

const props = defineProps<{
    section: PublicSection<FinalCtaData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const data = computed(() => props.section.data);
const shell = computed<PublicSection<FinalCtaData>>(() => ({
    ...props.section,
    heading: null,
    intro: null,
    eyebrow: null,
}));
const headingId = computed(() => `${props.section.anchor ?? props.section.id}-heading`);
const lightOutline =
    'border border-white/40 bg-transparent text-white hover:bg-white/10 dark:border-white/40 dark:bg-transparent dark:text-white dark:hover:bg-white/10';
</script>

<template>
    <SectionShell :section="shell">
        <div
            class="relative overflow-hidden rounded-[2rem] bg-linear-to-br from-primary-700 to-secondary-800 px-6 py-12 text-white sm:px-12"
            role="group"
            :aria-labelledby="section.heading ? headingId : undefined"
        >
            <div
                class="pointer-events-none absolute inset-0 bg-zellige opacity-60 brightness-0 invert"
                aria-hidden="true"
            />
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex max-w-2xl flex-col gap-3">
                    <p v-if="section.eyebrow" class="text-sm font-semibold text-primary-100">{{ section.eyebrow }}</p>
                    <h2
                        v-if="section.heading"
                        :id="headingId"
                        v-bind="langAttrs(section.heading_lang)"
                        class="text-2xl font-bold sm:text-3xl"
                    >
                        {{ section.heading }}
                    </h2>
                    <p v-if="data.text" v-bind="langAttrs(data.text_lang)" class="text-lg text-primary-50">
                        {{ data.text }}
                    </p>
                </div>
                <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                    <LandingButton
                        v-if="data.join && data.primary_href"
                        :href="data.primary_href"
                        placement="final_cta"
                        variant="accent"
                    >
                        {{ data.join }}
                        <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                    </LandingButton>
                    <LandingButton
                        v-if="data.secondary_label && data.secondary_href"
                        :href="data.secondary_href"
                        placement="final_cta"
                        variant="ghost"
                        :class="lightOutline"
                    >
                        {{ data.secondary_label }}
                    </LandingButton>
                    <template v-else>
                        <LandingButton
                            v-if="data.download && data.app_href"
                            :href="data.app_href"
                            placement="final_cta"
                            event="cta_download_app"
                            variant="ghost"
                            :class="lightOutline"
                        >
                            <Smartphone class="size-5" aria-hidden="true" />
                            {{ data.download }}
                        </LandingButton>
                        <LandingButton
                            v-if="data.contact && data.contact_href"
                            :href="data.contact_href"
                            placement="final_cta"
                            event="cta_contact"
                            variant="ghost"
                            :class="lightOutline"
                        >
                            <Mail class="size-5" aria-hidden="true" />
                            {{ data.contact }}
                        </LandingButton>
                    </template>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
