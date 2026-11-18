<script setup lang="ts">
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import LandingLink from '@/components/landing/LandingLink.vue';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * "Who we are" (contract §3.2 `who_we_are`): ALGERIANSOR COMMUNITY's summary, mission, vision, values and founding
 * story, all from the company profile CMS. Texts that fell back to another language carry their `lang`/`dir`.
 */
interface WhoWeAreData {
    mission_label: string | null;
    vision_label: string | null;
    values_heading: string | null;
    story_heading: string | null;
    about_link: string | null;
    about_href: string | null;
    company_name: string | null;
    tagline: string | null;
    founding_year: number | null;
    summary: string | null;
    summary_lang?: LocaleCode;
    mission: string | null;
    mission_lang?: LocaleCode;
    vision: string | null;
    vision_lang?: LocaleCode;
    founding_story: string | null;
    founding_story_lang?: LocaleCode;
    values: { icon: string; title: string; description: string | null }[];
}

const props = defineProps<{
    section: PublicSection<WhoWeAreData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const data = computed(() => props.section.data);

const statements = computed(() =>
    [
        {
            key: 'mission',
            label: data.value.mission_label,
            text: data.value.mission,
            lang: data.value.mission_lang,
            icon: 'target',
        },
        {
            key: 'vision',
            label: data.value.vision_label,
            text: data.value.vision,
            lang: data.value.vision_lang,
            icon: 'eye',
        },
    ].filter((statement) => statement.text),
);
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <div class="flex flex-col gap-5">
                <p v-if="data.tagline" class="text-2xl leading-snug font-bold text-ink-900 dark:text-sand-50">
                    {{ data.tagline }}
                </p>
                <p
                    v-if="data.summary"
                    v-bind="langAttrs(data.summary_lang)"
                    class="text-lg leading-relaxed text-ink-700 dark:text-ink-200"
                >
                    {{ data.summary }}
                </p>
                <div
                    v-if="data.founding_story"
                    class="rounded-xl border border-sand-200 bg-white p-5 dark:border-ink-800 dark:bg-ink-900"
                >
                    <h3 v-if="data.story_heading" class="mb-2 font-semibold text-ink-900 dark:text-sand-50">
                        {{ data.story_heading }}
                    </h3>
                    <p
                        v-bind="langAttrs(data.founding_story_lang)"
                        class="leading-relaxed text-ink-600 dark:text-ink-300"
                    >
                        {{ data.founding_story }}
                    </p>
                </div>
                <LandingLink
                    v-if="data.about_href && data.about_link"
                    :href="data.about_href"
                    class="inline-flex w-fit items-center gap-2 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ data.about_link }}
                    <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                </LandingLink>
            </div>

            <div class="flex flex-col gap-6">
                <div v-if="statements.length" class="grid gap-4 sm:grid-cols-2">
                    <article
                        v-for="statement in statements"
                        :key="statement.key"
                        class="flex flex-col gap-3 rounded-xl border border-sand-200 bg-white p-6 dark:border-ink-800 dark:bg-ink-900"
                    >
                        <IconBadge :name="statement.icon" tone="neutral" />
                        <h3 v-if="statement.label" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                            {{ statement.label }}
                        </h3>
                        <p v-bind="langAttrs(statement.lang)" class="leading-relaxed text-ink-600 dark:text-ink-300">
                            {{ statement.text }}
                        </p>
                    </article>
                </div>

                <div v-if="data.values.length" class="flex flex-col gap-4">
                    <h3 v-if="data.values_heading" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                        {{ data.values_heading }}
                    </h3>
                    <ul class="grid gap-3 sm:grid-cols-2">
                        <li
                            v-for="value in data.values"
                            :key="value.title"
                            class="flex gap-3 rounded-xl border border-sand-200 bg-white p-4 dark:border-ink-800 dark:bg-ink-900"
                        >
                            <IconBadge :name="value.icon" tone="neutral" class="shrink-0" />
                            <div class="flex flex-col gap-1">
                                <p class="font-semibold text-ink-900 dark:text-sand-50">{{ value.title }}</p>
                                <p v-if="value.description" class="text-sm text-ink-600 dark:text-ink-300">
                                    {{ value.description }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
