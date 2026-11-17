<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Newspaper, Star } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import SeoHead from '@/components/seo/SeoHead.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import Card from '@/components/ui/Card.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { ImageSource, LocaleCode, SeoData } from '@/types';

/**
 * Public news index `/news` (Phase 8 contract §8.3, ADR P8-F): published articles, featured first then newest, a
 * category filter (`?category=`) and previous/next pagination. Texts missing in the page's language fall back to
 * Arabic and carry their own `lang`/`dir`.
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

const props = defineProps<{
    articles: NewsCard[];
    pagination: {
        current_page: number;
        last_page: number;
        total: number;
        prev_url: string | null;
        next_url: string | null;
    };
    categories: Record<string, string>;
    category: string | null;
    seo: SeoData;
}>();

const { t } = useI18n();
const { formatDate, formatNumber } = useLocale();

const direction = (lang: LocaleCode | null): 'rtl' | 'ltr' | undefined =>
    lang === null ? undefined : lang === 'ar' ? 'rtl' : 'ltr';

const categoryHref = (value: string | null): string =>
    value === null ? props.seo.canonical : `${props.seo.canonical}?category=${encodeURIComponent(value)}`;

const chipClass = (active: boolean): string =>
    active
        ? 'border-primary-700 bg-primary-700 text-white dark:border-primary-300 dark:bg-primary-300 dark:text-ink-950'
        : 'border-sand-200 bg-white text-ink-700 hover:border-primary-600 dark:border-ink-700 dark:bg-ink-900 dark:text-ink-200';
</script>

<template>
    <PublicLayout :title="t('news.title')">
        <SeoHead :seo="seo" />
        <section class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('news.title') }}</h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('news.intro') }}</p>
            </header>

            <nav :aria-label="t('news.filter_label')">
                <ul role="list" class="flex flex-wrap gap-2">
                    <li>
                        <Link
                            :href="categoryHref(null)"
                            preserve-scroll
                            :aria-current="category === null ? 'page' : undefined"
                            class="inline-flex rounded-full border px-3 py-1 text-sm font-medium"
                            :class="chipClass(category === null)"
                        >
                            {{ t('news.all_categories') }}
                        </Link>
                    </li>
                    <li v-for="(label, value) in categories" :key="value">
                        <Link
                            :href="categoryHref(String(value))"
                            preserve-scroll
                            :aria-current="category === value ? 'page' : undefined"
                            class="inline-flex rounded-full border px-3 py-1 text-sm font-medium"
                            :class="chipClass(category === value)"
                        >
                            {{ label }}
                        </Link>
                    </li>
                </ul>
            </nav>

            <Card v-if="articles.length === 0" class="flex flex-col items-start gap-4">
                <Newspaper class="size-10 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                    {{ category === null ? t('news.empty') : t('news.empty_category') }}
                </p>
            </Card>

            <ul v-else role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="article in articles"
                    :key="article.slug"
                    :data-article="article.slug"
                    class="flex flex-col overflow-hidden rounded-card border border-sand-200 bg-white shadow-xs dark:border-ink-800 dark:bg-ink-900"
                >
                    <ResponsiveImage
                        v-if="article.image"
                        :image="article.image"
                        sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                        img-class="aspect-[1200/630] w-full object-cover"
                    />
                    <article class="flex flex-1 flex-col gap-3 p-5">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span
                                class="rounded-full bg-sand-100 px-2.5 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                            >
                                {{ article.category_label }}
                            </span>
                            <span
                                v-if="article.is_featured"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-primary-700 dark:text-primary-300"
                            >
                                <Star class="size-3.5" aria-hidden="true" />{{ t('news.featured') }}
                            </span>
                        </div>
                        <h2
                            class="text-lg leading-snug font-bold text-ink-900 dark:text-sand-50"
                            :lang="article.title_lang ?? undefined"
                            :dir="direction(article.title_lang)"
                        >
                            <Link
                                :href="article.url"
                                class="underline-offset-4 hover:underline focus-visible:underline"
                            >
                                {{ article.title }}
                            </Link>
                        </h2>
                        <p v-if="article.published_at" class="text-sm text-ink-600 dark:text-ink-300">
                            <time :datetime="article.published_at">
                                {{ t('news.published_on', { date: formatDate(article.published_at) }) }}
                            </time>
                        </p>
                        <p
                            v-if="article.excerpt"
                            class="leading-relaxed text-ink-700 dark:text-ink-200"
                            :lang="article.excerpt_lang ?? undefined"
                            :dir="direction(article.excerpt_lang)"
                        >
                            {{ article.excerpt }}
                        </p>
                        <Link
                            :href="article.url"
                            class="mt-auto w-fit text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                        >
                            {{ t('news.read_more') }}<span class="sr-only">: {{ article.title }}</span>
                        </Link>
                    </article>
                </li>
            </ul>

            <nav
                v-if="pagination.last_page > 1"
                :aria-label="t('news.pagination')"
                class="flex items-center justify-between gap-4 text-sm"
            >
                <Link
                    v-if="pagination.prev_url"
                    :href="pagination.prev_url"
                    rel="prev"
                    class="inline-flex items-center gap-1 font-semibold text-primary-700 dark:text-primary-300"
                >
                    <ChevronLeft class="size-4" :class="mirrorClass" aria-hidden="true" />{{ t('news.previous') }}
                </Link>
                <span v-else />
                <span class="text-ink-600 dark:text-ink-300">
                    {{
                        t('news.page_of', {
                            current: formatNumber(pagination.current_page),
                            last: formatNumber(pagination.last_page),
                        })
                    }}
                </span>
                <Link
                    v-if="pagination.next_url"
                    :href="pagination.next_url"
                    rel="next"
                    class="inline-flex items-center gap-1 font-semibold text-primary-700 dark:text-primary-300"
                >
                    {{ t('news.next') }}<ChevronRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                </Link>
                <span v-else />
            </nav>
        </section>
    </PublicLayout>
</template>
