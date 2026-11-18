<script setup lang="ts">
import { ArrowRight, Check } from '@lucide/vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingLink from '@/components/landing/LandingLink.vue';
import PhoneMockup from '@/components/site/PhoneMockup.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass, useDirection } from '@/composables/useDirection';
import { resolveIcon } from '@/lib/icons';
import type { ImageSource, PublicPageKey, PublicSection } from '@/types';

/**
 * The platform tour (contract §3.2 `feature_tour`): accessible tabs (reka-ui: arrow keys, Home/End, mirrored in
 * right-to-left pages), one per feature, with its bullet points and web/app screenshots. Modules that are not open
 * yet say "Coming soon" and point to the programme's pillars.
 */
interface FeatureTab {
    key: string;
    icon: string;
    label: string;
    title: string | null;
    bullets: string[];
    href: string | null;
    available: boolean;
    web_image: ImageSource | null;
    app_image: ImageSource | null;
}

const props = defineProps<{
    section: PublicSection<{ tablist_label: string | null; tabs: FeatureTab[] }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { direction } = useDirection();

const tabs = computed(() => props.section.data.tabs);

function withAlt(image: ImageSource, label: string): ImageSource {
    return { ...image, alt: image.alt || t('landing.feature_tour.screenshot_alt', { feature: label }) };
}
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <TabsRoot
            :default-value="tabs[0]?.key"
            :dir="direction"
            :unmount-on-hide="false"
            activation-mode="manual"
            class="flex flex-col gap-6"
        >
            <TabsList
                :aria-label="section.data.tablist_label ?? undefined"
                class="-mx-4 flex snap-x gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:flex-wrap sm:px-0"
            >
                <TabsTrigger
                    v-for="tab in tabs"
                    :key="tab.key"
                    :value="tab.key"
                    class="inline-flex min-h-11 shrink-0 snap-start items-center gap-2 rounded-full border border-sand-300 bg-white px-4 text-sm font-semibold text-ink-700 transition-colors hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 data-[state=active]:border-primary-600 data-[state=active]:bg-primary-600 data-[state=active]:text-white dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800"
                >
                    <component :is="resolveIcon(tab.icon)" class="size-4" aria-hidden="true" />
                    {{ tab.label }}
                    <span
                        v-if="!tab.available"
                        class="rounded-full bg-sand-100 px-2 py-0.5 text-xs text-ink-700 dark:bg-ink-800 dark:text-sand-200"
                    >
                        {{ t('landing.common.coming_soon') }}
                    </span>
                </TabsTrigger>
            </TabsList>

            <TabsContent
                v-for="tab in tabs"
                :key="tab.key"
                :value="tab.key"
                class="grid gap-8 rounded-xl border border-sand-200 bg-white p-5 focus-visible:outline-2 focus-visible:outline-primary-600 sm:p-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:items-center dark:border-ink-800 dark:bg-ink-900"
            >
                <div class="flex flex-col gap-4">
                    <h3 v-if="tab.title" class="text-2xl font-bold text-ink-900 dark:text-sand-50">{{ tab.title }}</h3>
                    <ul class="flex flex-col gap-3">
                        <li v-for="(bullet, index) in tab.bullets" :key="index" class="flex gap-3">
                            <Check
                                class="mt-1 size-5 shrink-0 text-primary-600 dark:text-primary-400"
                                aria-hidden="true"
                            />
                            <span class="leading-relaxed text-ink-700 dark:text-ink-200">{{ bullet }}</span>
                        </li>
                    </ul>
                    <p v-if="!tab.available" class="text-sm text-ink-500 dark:text-ink-400">
                        {{ t('landing.common.module_coming') }}
                    </p>
                    <LandingLink
                        v-if="tab.href"
                        :href="tab.href"
                        class="inline-flex w-fit items-center gap-2 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                    >
                        {{ t('landing.common.learn_more') }}
                        <span class="sr-only">: {{ tab.label }}</span>
                        <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                    </LandingLink>
                </div>

                <div class="relative flex items-end gap-4">
                    <figure
                        v-if="tab.web_image"
                        class="flex-1 overflow-hidden rounded-xl border border-sand-200 bg-sand-50 dark:border-ink-700 dark:bg-ink-950"
                    >
                        <div
                            class="flex gap-1.5 border-b border-sand-200 px-3 py-2 dark:border-ink-700"
                            aria-hidden="true"
                        >
                            <span class="size-2.5 rounded-full bg-sand-300 dark:bg-ink-700" />
                            <span class="size-2.5 rounded-full bg-sand-300 dark:bg-ink-700" />
                            <span class="size-2.5 rounded-full bg-sand-300 dark:bg-ink-700" />
                        </div>
                        <ResponsiveImage
                            :image="withAlt(tab.web_image, tab.label)"
                            sizes="(min-width: 1024px) 40vw, 90vw"
                            img-class="aspect-[8/5] h-auto w-full object-cover"
                        />
                        <figcaption class="sr-only">{{ t('landing.feature_tour.view_web') }}</figcaption>
                    </figure>
                    <div v-if="tab.app_image" class="hidden w-40 shrink-0 sm:block">
                        <PhoneMockup
                            :image="withAlt(tab.app_image, tab.label)"
                            :label="t('landing.feature_tour.view_app')"
                        />
                    </div>
                </div>
            </TabsContent>
        </TabsRoot>
    </SectionShell>
</template>
