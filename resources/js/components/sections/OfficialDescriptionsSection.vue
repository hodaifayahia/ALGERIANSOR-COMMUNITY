<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CopyButton from '@/components/pages/CopyButton.vue';
import { langAttrs, type OfficialDescriptionsData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `official_descriptions` (/media-kit): the official descriptions of the programme (short, medium, long) and the
 * company boilerplates, each ready to copy, with the key facts journalists need.
 */
const props = defineProps<SectionComponentProps<OfficialDescriptionsData>>();
const { t } = useI18n();

const data = computed(() => props.section.data);

const facts = computed(() =>
    [
        { key: 'company_name', value: data.value.facts.company_name },
        { key: 'name_ar', value: data.value.facts.name_ar },
        { key: 'legal_form', value: data.value.facts.legal_form },
        {
            key: 'founding_year',
            value: data.value.facts.founding_year === null ? null : String(data.value.facts.founding_year),
        },
        { key: 'headquarters', value: data.value.facts.headquarters },
    ].filter((fact): fact is { key: string; value: string } => fact.value !== null && fact.value !== ''),
);
</script>

<template>
    <SectionShell :section="section">
        <div class="grid gap-10 lg:grid-cols-3">
            <div class="flex flex-col gap-6 lg:col-span-2">
                <article
                    v-for="description in data.descriptions"
                    :key="`description-${description.key}`"
                    class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
                >
                    <h3 class="font-semibold text-ink-900 dark:text-sand-50">
                        {{ t(`pages.descriptions.lengths.${description.key}`) }}
                    </h3>
                    <p
                        v-bind="langAttrs(description.text_lang)"
                        class="leading-relaxed whitespace-pre-line text-ink-700 dark:text-ink-200"
                    >
                        {{ description.text }}
                    </p>
                    <div>
                        <CopyButton
                            :text="description.text"
                            :label="t('pages.descriptions.copy')"
                            :copied-label="t('pages.common.copied')"
                        />
                    </div>
                </article>
                <article
                    v-for="boilerplate in data.boilerplates"
                    :key="`boilerplate-${boilerplate.key}`"
                    class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
                >
                    <h3 class="font-semibold text-ink-900 dark:text-sand-50">
                        {{ t(`pages.descriptions.boilerplates.${boilerplate.key}`) }}
                    </h3>
                    <p
                        v-bind="langAttrs(boilerplate.text_lang)"
                        class="leading-relaxed whitespace-pre-line text-ink-700 dark:text-ink-200"
                    >
                        {{ boilerplate.text }}
                    </p>
                    <div>
                        <CopyButton
                            :text="boilerplate.text"
                            :label="t('pages.descriptions.copy')"
                            :copied-label="t('pages.common.copied')"
                        />
                    </div>
                </article>
            </div>

            <aside v-if="facts.length > 0 || data.facts.website || data.facts.press_email" class="flex flex-col gap-4">
                <h3 class="font-semibold text-ink-900 dark:text-sand-50">
                    {{ t('pages.descriptions.facts_heading') }}
                </h3>
                <dl class="flex flex-col gap-4 rounded-2xl bg-sand-50 p-5 dark:bg-ink-800">
                    <div v-for="fact in facts" :key="fact.key" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">
                            {{ t(`pages.descriptions.facts.${fact.key}`) }}
                        </dt>
                        <dd
                            class="font-semibold text-ink-900 dark:text-sand-50"
                            v-bind="fact.key === 'name_ar' ? { lang: 'ar', dir: 'rtl' } : {}"
                        >
                            {{ fact.value }}
                        </dd>
                    </div>
                    <div v-if="data.facts.website" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">
                            {{ t('pages.descriptions.facts.website') }}
                        </dt>
                        <dd>
                            <a
                                :href="data.facts.website"
                                rel="noopener"
                                target="_blank"
                                dir="ltr"
                                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ data.facts.website }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="data.facts.press_email" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">
                            {{ t('pages.descriptions.facts.press_email') }}
                        </dt>
                        <dd>
                            <a
                                :href="`mailto:${data.facts.press_email}`"
                                dir="ltr"
                                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ data.facts.press_email }}
                            </a>
                        </dd>
                    </div>
                </dl>
            </aside>
        </div>
    </SectionShell>
</template>
