<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import SeoHead from '@/components/seo/SeoHead.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { ImageSource, LocaleCode, SeoData } from '@/types';

/**
 * Public news article `/news/{slug}` (Phase 8 contract §8.3, ADR P8-F): category, date, title, cover and the body
 * (HTML sanitized server-side by ContentSanitizer, hence `v-html`), then up to three related articles of the same
 * category. Texts missing in the page's language fall back to Arabic and carry their own `lang`/`dir`.
 */
interface NewsCard {
    slug: string;
    url: string;
    title: string;
    title_lang: LocaleCode | null;
    excerpt: string | null;
    excerpt_lang: LocaleCode | null;
    category: string;
    category_label: string;
    published_at: string | null;
    is_featured: boolean;
    image: ImageSource | null;
}

interface NewsArticle extends NewsCard {
    body: string;
    body_lang: LocaleCode | null;
    updated_at: string | null;
}

defineProps<{
    article: NewsArticle;
    related: NewsCard[];
    indexUrl: string;
    seo: SeoData;
}>();

const { t } = useI18n();
const { formatDate } = useLocale();

const direction = (lang: LocaleCode | null): 'rtl' | 'ltr' | undefined =>
    lang === null ? undefined : lang === 'ar' ? 'rtl' : 'ltr';
</script>

<template>
    <PublicLayout :title="article.title">
        <SeoHead :seo="seo" />
        <article class="mx-auto flex max-w-3xl flex-col gap-6 px-4 py-12 sm:px-6 sm:py-16">
            <Link
                :href="indexUrl"
                class="inline-flex w-fit items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                <ArrowLeft class="size-4" :class="mirrorClass" aria-hidden="true" />{{ t('news.back') }}
            </Link>

            <header class="flex flex-col gap-3">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span
                        class="rounded-full bg-sand-100 px-2.5 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                    >
                        {{ article.category_label }}
                    </span>
                    <time
                        v-if="article.published_at"
                        :datetime="article.published_at"
                        class="text-ink-600 dark:text-ink-300"
                    >
                        {{ t('news.published_on', { date: formatDate(article.published_at) }) }}
                    </time>
                </div>
                <h1
                    class="text-3xl leading-tight font-bold text-ink-900 sm:text-4xl dark:text-sand-50"
                    :lang="article.title_lang ?? undefined"
                    :dir="direction(article.title_lang)"
                >
                    {{ article.title }}
                </h1>
                <p
                    v-if="article.excerpt"
                    class="text-lg leading-relaxed text-ink-700 dark:text-ink-200"
                    :lang="article.excerpt_lang ?? undefined"
                    :dir="direction(article.excerpt_lang)"
                >
                    {{ article.excerpt }}
                </p>
            </header>

            <ResponsiveImage
                v-if="article.image"
                :image="article.image"
                loading="eager"
                fetchpriority="high"
                sizes="(min-width: 768px) 768px, 100vw"
                img-class="aspect-[1200/630] w-full rounded-card object-cover"
            />

            <!-- eslint-disable vue/no-v-html -- sanitized server-side (ContentSanitizer, ADR P8-F) -->
            <div
                class="flex flex-col gap-4 text-lg leading-relaxed break-words text-ink-700 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline [&_a]:underline-offset-4 dark:[&_a]:text-primary-300 [&_blockquote]:border-s-4 [&_blockquote]:border-sand-200 [&_blockquote]:ps-4 [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-ink-900 dark:[&_h2]:text-sand-50 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-ink-900 dark:[&_h3]:text-sand-50 [&_li]:ms-6 [&_ol]:list-decimal [&_strong]:text-ink-900 dark:[&_strong]:text-sand-50 [&_ul]:list-disc"
                :lang="article.body_lang ?? undefined"
                :dir="direction(article.body_lang)"
                v-html="article.body"
            />
            <!-- eslint-enable vue/no-v-html -->

            <section v-if="related.length > 0" aria-labelledby="related-news" class="mt-8 flex flex-col gap-4">
                <h2 id="related-news" class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                    {{ t('news.related') }}
                </h2>
                <ul role="list" class="grid gap-4 sm:grid-cols-3">
                    <li
                        v-for="item in related"
                        :key="item.slug"
                        class="flex flex-col gap-2 rounded-card border border-sand-200 bg-white p-4 dark:border-ink-800 dark:bg-ink-900"
                    >
                        <Link
                            :href="item.url"
                            class="font-semibold text-ink-900 underline-offset-4 hover:underline dark:text-sand-50"
                            :lang="item.title_lang ?? undefined"
                            :dir="direction(item.title_lang)"
                        >
                            {{ item.title }}
                        </Link>
                        <time
                            v-if="item.published_at"
                            :datetime="item.published_at"
                            class="text-sm text-ink-600 dark:text-ink-300"
                        >
                            {{ formatDate(item.published_at) }}
                        </time>
                    </li>
                </ul>
            </section>
        </article>
    </PublicLayout>
</template>
