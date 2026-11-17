<script setup lang="ts">
import { ArrowRight, Info } from '@lucide/vue';
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import LandingButton from '@/components/landing/LandingButton.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import type { ImageSource, LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * The header of every page except home (contract §3.2 `page_hero`): its heading is the page's only `h1`; optional
 * buttons, illustration (eager, the page's LCP image) and note.
 */
interface PageHeroData {
    primary_cta: string | null;
    primary_href: string | null;
    secondary_cta: string | null;
    secondary_href: string | null;
    image: ImageSource | null;
    note: string | null;
    note_lang?: LocaleCode;
}

const props = defineProps<{
    section: PublicSection<PageHeroData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const data = computed(() => props.section.data);
const placement = computed(() => (props.pageKey === 'for_partners' ? 'for_partners' : 'page_hero'));
</script>

<template>
    <SectionShell :section="section" :heading-level="1" tone="sand" width="wide">
        <div :class="['grid gap-8', data.image ? 'lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:items-center' : '']">
            <div class="flex flex-col gap-5">
                <div
                    v-if="(data.primary_cta && data.primary_href) || (data.secondary_cta && data.secondary_href)"
                    class="flex flex-col gap-3 sm:flex-row sm:flex-wrap"
                >
                    <LandingButton
                        v-if="data.primary_cta && data.primary_href"
                        :href="data.primary_href"
                        :placement="placement"
                    >
                        {{ data.primary_cta }}
                        <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                    </LandingButton>
                    <LandingButton
                        v-if="data.secondary_cta && data.secondary_href"
                        :href="data.secondary_href"
                        :placement="placement"
                        variant="outline"
                    >
                        {{ data.secondary_cta }}
                    </LandingButton>
                </div>
                <p
                    v-if="data.note"
                    v-bind="langAttrs(data.note_lang)"
                    class="flex max-w-2xl gap-2 rounded-card bg-white/80 p-4 text-sm text-ink-700 dark:bg-ink-900/80 dark:text-ink-200"
                >
                    <Info class="mt-0.5 size-4 shrink-0 text-primary-600 dark:text-primary-300" aria-hidden="true" />
                    <span>{{ data.note }}</span>
                </p>
            </div>
            <ResponsiveImage
                v-if="data.image"
                :image="{ ...data.image, alt: '' }"
                loading="eager"
                fetchpriority="high"
                sizes="(min-width: 1024px) 40vw, 92vw"
                img-class="aspect-[8/5] h-auto w-full rounded-[1.5rem] object-cover shadow-card"
            />
        </div>
    </SectionShell>
</template>
