<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import HelpGuideCard from '@/components/help/HelpGuideCard.vue';
import type { HelpGuideCard as HelpGuideCardData, HelpGuideDocument, HelpTocEntry } from '@/components/help/types';
import SeoHead from '@/components/seo/SeoHead.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import { usePublicSite } from '@/composables/usePublicSite';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SeoData } from '@/types';

/**
 * A help guide `/help/{guide}` (Phase 11 contract §8.2): title, summary, last update, print link for role guides,
 * table of contents (h2/h3), the guide body (Markdown rendered and sanitised server-side, hence `v-html`) and up to
 * four related guides.
 */
defineProps<{
    guide: HelpGuideDocument;
    toc: HelpTocEntry[];
    related: HelpGuideCardData[];
    indexUrl: string;
    seo: SeoData;
}>();

const { t } = useI18n();
const { formatDate } = useLocale();
const { url } = usePublicSite();
</script>

<template>
    <PublicLayout :title="seo.title">
        <SeoHead :seo="seo" />
        <div class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <Link
                :href="indexUrl"
                class="inline-flex w-fit items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                <ArrowLeft class="size-4" :class="mirrorClass" aria-hidden="true" />{{ t('help.back') }}
            </Link>

            <header class="flex max-w-3xl flex-col gap-3">
                <h1 class="text-3xl leading-tight font-bold text-ink-900 sm:text-4xl dark:text-sand-50">
                    {{ guide.title }}
                </h1>
                <p class="text-lg leading-relaxed text-ink-700 dark:text-ink-200">{{ guide.summary }}</p>
                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <time :datetime="guide.updated_at" class="text-ink-600 dark:text-ink-300">
                        {{ t('help.updated_at') }}: {{ formatDate(guide.updated_at) }}
                    </time>
                    <a
                        v-if="guide.print_url"
                        :href="guide.print_url"
                        class="inline-flex items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                    >
                        <Printer class="size-4" aria-hidden="true" />{{ t('help.print') }}
                    </a>
                </div>
            </header>

            <div class="grid gap-10 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <nav
                    v-if="toc.length > 0"
                    :aria-label="t('help.toc')"
                    class="h-fit rounded-card border border-sand-200 p-4 lg:sticky lg:top-24 dark:border-ink-700"
                >
                    <p class="mb-2 text-sm font-bold text-ink-900 dark:text-sand-50">{{ t('help.toc') }}</p>
                    <ol class="flex flex-col gap-1.5 text-sm">
                        <li v-for="entry in toc" :key="entry.id" :class="entry.level === 3 ? 'ps-4' : ''">
                            <a
                                :href="`#${entry.id}`"
                                class="text-ink-700 underline-offset-4 hover:text-primary-700 hover:underline dark:text-ink-200 dark:hover:text-primary-300"
                            >
                                {{ entry.text }}
                            </a>
                        </li>
                    </ol>
                </nav>

                <!-- eslint-disable vue/no-v-html -- sanitised server-side (HelpCentre: html_input strip, unsafe links dropped) -->
                <article
                    class="flex max-w-3xl min-w-0 flex-col gap-4 text-lg leading-relaxed break-words text-ink-700 lg:col-start-2 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline [&_a]:underline-offset-4 dark:[&_a]:text-primary-300 [&_blockquote]:border-s-4 [&_blockquote]:border-sand-200 [&_blockquote]:ps-4 [&_code]:rounded [&_code]:bg-sand-100 [&_code]:px-1 dark:[&_code]:bg-ink-800 [&_h2]:mt-4 [&_h2]:scroll-mt-24 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-ink-900 dark:[&_h2]:text-sand-50 [&_h3]:scroll-mt-24 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-ink-900 dark:[&_h3]:text-sand-50 [&_li]:ms-6 [&_ol]:list-decimal [&_strong]:text-ink-900 dark:[&_strong]:text-sand-50 [&_table]:w-full [&_td]:border [&_td]:border-sand-200 [&_td]:p-2 [&_th]:border [&_th]:border-sand-200 [&_th]:p-2 [&_th]:text-start [&_ul]:list-disc"
                    v-html="guide.html"
                />
                <!-- eslint-enable vue/no-v-html -->
            </div>

            <section v-if="related.length > 0" class="flex flex-col gap-4">
                <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ t('help.related') }}</h2>
                <ul role="list" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="item in related" :key="item.key">
                        <HelpGuideCard :guide="item" />
                    </li>
                </ul>
            </section>

            <p>
                <Link
                    :href="url('contact')"
                    class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('help.contact_cta') }}
                </Link>
            </p>
        </div>
    </PublicLayout>
</template>
