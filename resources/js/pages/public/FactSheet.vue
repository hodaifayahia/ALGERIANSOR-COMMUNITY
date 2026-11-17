<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type FactSheetData } from '@/components/pages/types';
import SeoHead from '@/components/seo/SeoHead.vue';
import { mirrorClass } from '@/composables/useDirection';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate, formatNumber } from '@/lib/format';
import type { SeoData } from '@/types';

/**
 * Printable fact sheet of the media kit (ADR P3-J): one A4 page generated from the company profile and the live
 * figures, printed or saved as PDF by the browser ("Print / save as PDF"). Unfilled company facts are not shown; demo
 * figures (showcase environments only) are labelled as such.
 */
const props = defineProps<{
    seo: SeoData;
    sheet: FactSheetData;
}>();

const { t, locale } = useI18n();

const generatedAt = computed(() => formatDate(props.sheet.generated_at, locale.value));

const facts = computed(() =>
    [
        { key: 'legal_form', value: props.sheet.company.legal_form },
        {
            key: 'founding_year',
            value: props.sheet.company.founding_year === null ? null : String(props.sheet.company.founding_year),
        },
        { key: 'headquarters', value: props.sheet.company.headquarters },
    ].filter((fact): fact is { key: string; value: string } => fact.value !== null && fact.value !== ''),
);

const contacts = computed(() =>
    [
        { key: 'email', value: props.sheet.contact.email, ltr: true },
        {
            key: 'press_email',
            value:
                props.sheet.contact.press_email !== props.sheet.contact.email ? props.sheet.contact.press_email : null,
            ltr: true,
        },
        { key: 'phone', value: props.sheet.contact.phone, ltr: true },
        { key: 'address', value: props.sheet.contact.address, ltr: false },
    ].filter((contact): contact is { key: string; value: string; ltr: boolean } => contact.value !== null),
);

function print(): void {
    window.print();
}
</script>

<template>
    <PublicLayout :title="seo.title">
        <SeoHead :seo="seo" />

        <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 py-10 sm:px-6">
            <div class="fact-sheet-toolbar flex flex-wrap items-center justify-between gap-3">
                <Link
                    :href="sheet.urls.media_kit"
                    class="inline-flex items-center gap-2 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    <ArrowLeft :class="['size-4', mirrorClass]" aria-hidden="true" />
                    {{ t('pages.fact_sheet.back') }}
                </Link>
                <button
                    type="button"
                    class="inline-flex h-11 items-center gap-2 rounded-control bg-primary-600 px-5 font-semibold text-white shadow-soft hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                    @click="print"
                >
                    <Printer class="size-5" aria-hidden="true" />
                    {{ t('pages.fact_sheet.print') }}
                </button>
            </div>

            <article
                class="fact-sheet flex flex-col gap-6 rounded-2xl border border-sand-200 bg-white p-8 text-ink-900 shadow-soft dark:border-ink-700"
                :aria-label="t('pages.fact_sheet.title')"
            >
                <header class="flex flex-wrap items-center justify-between gap-4 border-b border-sand-200 pb-5">
                    <div class="flex items-center gap-4">
                        <img
                            :src="sheet.brand.logo"
                            :alt="sheet.brand.name"
                            width="96"
                            height="75"
                            class="h-14 w-auto"
                        />
                        <div class="flex flex-col">
                            <h1 class="text-2xl font-bold">{{ sheet.programme.name ?? sheet.brand.name }}</h1>
                            <p class="text-sm text-ink-600">{{ t('pages.fact_sheet.title') }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-ink-600">{{ t('pages.fact_sheet.generated', { date: generatedAt }) }}</p>
                </header>

                <p
                    v-if="sheet.programme.description"
                    v-bind="langAttrs(sheet.programme.description_lang)"
                    class="leading-relaxed"
                >
                    {{ sheet.programme.description }}
                </p>

                <section class="flex flex-col gap-3" aria-labelledby="fact-sheet-partnership">
                    <h2 id="fact-sheet-partnership" class="text-lg font-bold text-primary-700">
                        {{ t('pages.fact_sheet.partnership') }}
                    </h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div v-if="sheet.company.name" class="flex flex-col">
                            <dt class="text-sm text-ink-500">{{ t('pages.fact_sheet.labels.company') }}</dt>
                            <dd class="font-semibold">{{ sheet.company.name }}</dd>
                        </div>
                        <div class="flex flex-col">
                            <dt class="text-sm text-ink-500">{{ t('pages.fact_sheet.labels.university') }}</dt>
                            <dd class="font-semibold">
                                {{ sheet.university.name }}
                                <span v-if="sheet.lead_faculty" class="block text-sm font-normal text-ink-600">
                                    {{ sheet.lead_faculty.name }}
                                </span>
                            </dd>
                        </div>
                        <div v-if="sheet.agreement" class="flex flex-col sm:col-span-2">
                            <dt class="text-sm text-ink-500">{{ t('pages.fact_sheet.labels.agreement') }}</dt>
                            <dd class="font-semibold">
                                {{ sheet.agreement.title }} — {{ sheet.agreement.status_label }}
                                <span v-if="sheet.agreement.signed_at" class="font-normal">
                                    ({{ formatDate(sheet.agreement.signed_at, locale) }})
                                </span>
                            </dd>
                        </div>
                    </dl>
                </section>

                <section
                    v-if="sheet.metrics.length > 0"
                    class="flex flex-col gap-3"
                    aria-labelledby="fact-sheet-figures"
                >
                    <h2 id="fact-sheet-figures" class="text-lg font-bold text-primary-700">
                        {{ t('pages.fact_sheet.figures') }}
                    </h2>
                    <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div
                            v-for="metric in sheet.metrics"
                            :key="metric.key"
                            class="flex flex-col rounded-xl bg-sand-50 p-3"
                        >
                            <dt class="text-sm text-ink-600">{{ metric.label }}</dt>
                            <dd class="text-2xl font-bold tabular-nums">{{ formatNumber(metric.value, locale) }}</dd>
                        </div>
                    </dl>
                    <p v-if="sheet.showcase" class="text-sm font-semibold text-accent-800">
                        {{ t('pages.fact_sheet.demo') }}
                    </p>
                </section>

                <section
                    v-if="sheet.company.summary || facts.length > 0"
                    class="flex flex-col gap-3"
                    aria-labelledby="fact-sheet-company"
                >
                    <h2 id="fact-sheet-company" class="text-lg font-bold text-primary-700">
                        {{ sheet.company.name ?? t('pages.fact_sheet.labels.company') }}
                    </h2>
                    <p
                        v-if="sheet.company.summary"
                        v-bind="langAttrs(sheet.company.summary_lang)"
                        class="leading-relaxed"
                    >
                        {{ sheet.company.summary }}
                    </p>
                    <dl v-if="facts.length > 0" class="grid gap-3 sm:grid-cols-3">
                        <div v-for="fact in facts" :key="fact.key" class="flex flex-col">
                            <dt class="text-sm text-ink-500">{{ t(`pages.story.facts.${fact.key}`) }}</dt>
                            <dd class="font-semibold">{{ fact.value }}</dd>
                        </div>
                    </dl>
                </section>

                <section
                    v-if="contacts.length > 0 || sheet.company.website"
                    class="flex flex-col gap-3"
                    aria-labelledby="fact-sheet-contact"
                >
                    <h2 id="fact-sheet-contact" class="text-lg font-bold text-primary-700">
                        {{ t('pages.fact_sheet.contact') }}
                    </h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div v-for="contact in contacts" :key="contact.key" class="flex flex-col">
                            <dt class="text-sm text-ink-500">{{ t(`pages.fact_sheet.labels.${contact.key}`) }}</dt>
                            <dd class="font-semibold" :dir="contact.ltr ? 'ltr' : undefined">{{ contact.value }}</dd>
                        </div>
                        <div v-if="sheet.company.website" class="flex flex-col">
                            <dt class="text-sm text-ink-500">{{ t('pages.story.facts.website') }}</dt>
                            <dd class="font-semibold" dir="ltr">{{ sheet.company.website }}</dd>
                        </div>
                    </dl>
                </section>

                <footer class="border-t border-sand-200 pt-4 text-sm text-ink-600" dir="ltr">
                    {{ sheet.urls.home }}
                </footer>
            </article>
        </div>
    </PublicLayout>
</template>

<style>
@page {
    size: A4;
    margin: 14mm;
}

@media print {
    /* Print only the sheet: the site header, footer and toolbar stay on screen. */
    body:has(.fact-sheet) * {
        visibility: hidden;
    }

    body:has(.fact-sheet) .fact-sheet,
    body:has(.fact-sheet) .fact-sheet * {
        visibility: visible;
    }

    body:has(.fact-sheet) .fact-sheet {
        position: absolute;
        inset-block-start: 0;
        inset-inline-start: 0;
        width: 100%;
        border: 0;
        box-shadow: none;
        padding: 0;
    }
}
</style>
