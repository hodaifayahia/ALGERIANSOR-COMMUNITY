<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type StoryTimelineData } from '@/components/pages/types';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import type { SectionComponentProps } from '@/types';

/**
 * `story_timeline` (/about): the company's story (summary, founding story, full story in safe Markdown), its key facts
 * and the milestones as an ordered timeline. Every value comes from the company profile; unfilled facts are not shown.
 */
const props = defineProps<SectionComponentProps<StoryTimelineData>>();
const { t } = useI18n();

const data = computed(() => props.section.data);

const facts = computed(() => {
    const company = data.value.company;

    return [
        { key: 'legal_form', value: company.legal_form },
        { key: 'founding_year', value: company.founding_year === null ? null : String(company.founding_year) },
        { key: 'headquarters', value: company.headquarters },
        { key: 'registration_number', value: company.registration_number },
    ].filter((fact): fact is { key: string; value: string } => fact.value !== null && fact.value !== '');
});
</script>

<template>
    <SectionShell :section="section" width="default">
        <div class="grid gap-10 lg:grid-cols-5">
            <div class="flex flex-col gap-6 lg:col-span-3">
                <h3 v-if="data.story_heading" class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                    {{ data.story_heading }}
                </h3>
                <p v-if="data.company.tagline" class="text-lg font-semibold text-primary-700 dark:text-primary-300">
                    {{ data.company.tagline }}
                </p>
                <p
                    v-if="data.summary"
                    v-bind="langAttrs(data.summary_lang)"
                    class="text-lg leading-relaxed text-ink-700 dark:text-ink-200"
                >
                    {{ data.summary }}
                </p>
                <p
                    v-if="data.founding_story"
                    v-bind="langAttrs(data.founding_story_lang)"
                    class="leading-relaxed text-ink-700 dark:text-ink-200"
                >
                    {{ data.founding_story }}
                </p>
                <!-- full_story_html is SafeMarkdown output (raw HTML stripped, unsafe links removed; contract §3.1). -->
                <!-- eslint-disable vue/no-v-html -->
                <div
                    v-if="data.full_story_html"
                    class="flex flex-col gap-4 leading-relaxed text-ink-700 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline dark:[&_a]:text-primary-300 [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
                    v-html="data.full_story_html"
                />
                <!-- eslint-enable vue/no-v-html -->
            </div>

            <aside class="flex flex-col gap-6 lg:col-span-2">
                <ResponsiveImage
                    :image="data.image"
                    sizes="(min-width: 1024px) 40vw, 100vw"
                    img-class="aspect-[8/5] h-auto w-full rounded-2xl object-cover"
                />
                <dl
                    v-if="facts.length > 0 || data.company.website"
                    class="grid gap-4 rounded-2xl border border-sand-200 p-5 dark:border-ink-700"
                >
                    <div v-if="data.company.name" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.story.facts.name') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">
                            {{ data.company.name }}
                            <span v-if="data.company.name_ar" lang="ar" dir="rtl" class="block font-normal">
                                {{ data.company.name_ar }}
                            </span>
                        </dd>
                    </div>
                    <div v-for="fact in facts" :key="fact.key" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t(`pages.story.facts.${fact.key}`) }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">{{ fact.value }}</dd>
                    </div>
                    <div v-if="data.company.website" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.story.facts.website') }}</dt>
                        <dd>
                            <a
                                :href="data.company.website"
                                rel="noopener"
                                target="_blank"
                                class="inline-flex items-center gap-1 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                <span dir="ltr">{{ data.company.website }}</span>
                                <ExternalLink class="size-4" :class="mirrorClass" aria-hidden="true" />
                            </a>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.story.facts.partner') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">
                            <a
                                v-if="data.university.url"
                                :href="data.university.url"
                                rel="noopener"
                                target="_blank"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ data.university.name }}
                            </a>
                            <template v-else>{{ data.university.name }}</template>
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>

        <div v-if="data.timeline.length > 0" class="mt-14 flex flex-col gap-6">
            <h3 class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                {{ data.timeline_heading ?? t('pages.story.timeline') }}
            </h3>
            <ol class="relative flex flex-col gap-8 border-s-2 border-primary-200 ps-6 dark:border-primary-900">
                <li v-for="(milestone, index) in data.timeline" :key="index" class="relative flex flex-col gap-1">
                    <span
                        class="absolute -start-[1.95rem] top-1.5 size-3.5 rounded-full border-2 border-white bg-primary-600 dark:border-ink-950"
                        aria-hidden="true"
                    />
                    <p v-if="milestone.date" class="text-sm font-semibold text-primary-700 dark:text-primary-300">
                        <time :datetime="milestone.date">{{ milestone.date }}</time>
                    </p>
                    <h4
                        v-bind="langAttrs(milestone.title_lang)"
                        class="text-lg font-semibold text-ink-900 dark:text-sand-50"
                    >
                        {{ milestone.title }}
                    </h4>
                    <p
                        v-if="milestone.description"
                        v-bind="langAttrs(milestone.description_lang)"
                        class="text-ink-700 dark:text-ink-200"
                    >
                        {{ milestone.description }}
                    </p>
                </li>
            </ol>
        </div>

        <div v-if="data.awards.length > 0" class="mt-14 flex flex-col gap-4">
            <h3 class="text-2xl font-bold text-ink-900 dark:text-sand-50">{{ t('pages.story.awards') }}</h3>
            <ul class="grid gap-4 sm:grid-cols-2">
                <li
                    v-for="(award, index) in data.awards"
                    :key="index"
                    class="flex flex-col gap-1 rounded-2xl border border-sand-200 p-5 dark:border-ink-700"
                >
                    <p v-if="award.year" class="text-sm font-semibold text-accent-700 dark:text-accent-300">
                        {{ award.year }}
                    </p>
                    <p class="font-semibold text-ink-900 dark:text-sand-50">
                        <a
                            v-if="award.url"
                            :href="award.url"
                            rel="noopener"
                            target="_blank"
                            class="underline-offset-4 hover:underline"
                        >
                            {{ award.title }}
                        </a>
                        <template v-else>{{ award.title }}</template>
                    </p>
                    <p v-if="award.issuer" class="text-sm text-ink-600 dark:text-ink-300">{{ award.issuer }}</p>
                </li>
            </ul>
        </div>
    </SectionShell>
</template>
