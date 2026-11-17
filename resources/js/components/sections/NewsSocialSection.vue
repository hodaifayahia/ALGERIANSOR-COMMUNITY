<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Globe, Mail } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import NewsletterForm from '@/components/engage/NewsletterForm.vue';
import EmptyState from '@/components/site/EmptyState.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import VideoFacade from '@/components/site/VideoFacade.vue';
import { formatDate } from '@/lib/format';
import type { ImageSource, LocaleCode, SectionComponentProps, SharedApp, SocialNetwork } from '@/types';

/**
 * `news_social` (Phase 3 contract §3.2): the latest news (the news module later, the FICTIONAL demo news in the
 * showcase environments, else the empty state), the newsletter sign-up and the social links with the latest video
 * (YouTube loads only after a click, through VideoFacade). Demo news never link anywhere. Data from
 * App\Support\PublicSite\Sections\Presenters\NewsSocialPresenter; every URL is already safe.
 */
interface NewsItem {
    key: string;
    title: string;
    excerpt: string | null;
    excerpt_lang: LocaleCode | null;
    published_at: string | null;
    author: string | null;
    image: ImageSource | null;
    url: string | null;
}

const props = defineProps<
    SectionComponentProps<{
        news: NewsItem[];
        newsletter_heading: string | null;
        newsletter_intro: string | null;
        newsletter_pending_days: number;
        social_heading: string | null;
        social_intro: string | null;
        social: { network: SocialNetwork; url: string }[];
        video: { url: string; id: string } | null;
    }>
>();

const { t } = useI18n();
const page = usePage();

const locale = computed(() => (page.props.app as SharedApp).locale);
const headingId = computed(() => `${props.section.anchor ?? props.section.id}`);

const direction = (lang: LocaleCode | null): 'rtl' | 'ltr' | undefined =>
    lang === null ? undefined : lang === 'ar' ? 'rtl' : 'ltr';
</script>

<template>
    <SectionShell :section="section" width="wide">
        <div class="flex flex-col gap-14">
            <div>
                <EmptyState
                    v-if="section.data.news.length === 0"
                    :text="t('engage.news.empty_state')"
                    icon="newspaper"
                />

                <ul v-else class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="item in section.data.news"
                        :key="item.key"
                        class="flex flex-col overflow-hidden rounded-card border border-sand-200 bg-white shadow-xs dark:border-ink-800 dark:bg-ink-900"
                    >
                        <ResponsiveImage
                            v-if="item.image"
                            :image="item.image"
                            sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                            img-class="aspect-[16/10] w-full object-cover"
                        />
                        <article class="flex flex-1 flex-col gap-3 p-5">
                            <h3 class="text-lg leading-snug font-bold text-ink-900 dark:text-sand-50">
                                <a
                                    v-if="item.url"
                                    :href="item.url"
                                    class="underline-offset-4 hover:underline focus-visible:underline"
                                >
                                    {{ item.title }}
                                </a>
                                <template v-else>{{ item.title }}</template>
                            </h3>
                            <p v-if="item.published_at" class="text-sm text-ink-600 dark:text-ink-300">
                                <time :datetime="item.published_at">
                                    {{ t('engage.news.published_on', { date: formatDate(item.published_at, locale) }) }}
                                </time>
                                <template v-if="item.author"> · {{ item.author }}</template>
                            </p>
                            <p
                                v-if="item.excerpt"
                                class="leading-relaxed text-ink-700 dark:text-ink-200"
                                :lang="item.excerpt_lang ?? undefined"
                                :dir="direction(item.excerpt_lang)"
                            >
                                {{ item.excerpt }}
                            </p>
                            <a
                                v-if="item.url"
                                :href="item.url"
                                class="mt-auto w-fit text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ t('engage.news.read_more') }}<span class="sr-only">: {{ item.title }}</span>
                            </a>
                        </article>
                    </li>
                </ul>
            </div>

            <div class="grid gap-10 lg:grid-cols-2">
                <section
                    :aria-labelledby="`${headingId}-newsletter`"
                    class="flex flex-col gap-4 rounded-card border border-sand-200 bg-sand-50 p-6 dark:border-ink-800 dark:bg-ink-950"
                >
                    <h3 :id="`${headingId}-newsletter`" class="text-xl font-bold text-ink-900 dark:text-sand-50">
                        {{ section.data.newsletter_heading ?? t('engage.newsletter.heading') }}
                    </h3>
                    <p class="leading-relaxed text-ink-600 dark:text-ink-300">
                        {{ section.data.newsletter_intro ?? t('engage.newsletter.intro') }}
                    </p>
                    <NewsletterForm source="news_social" compact :pending-days="section.data.newsletter_pending_days" />
                </section>

                <section :aria-labelledby="`${headingId}-social`" class="flex flex-col gap-4 p-1">
                    <h3 :id="`${headingId}-social`" class="text-xl font-bold text-ink-900 dark:text-sand-50">
                        {{ section.data.social_heading ?? t('engage.social.heading') }}
                    </h3>
                    <p v-if="section.data.social_intro" class="leading-relaxed text-ink-600 dark:text-ink-300">
                        {{ section.data.social_intro }}
                    </p>

                    <ul v-if="section.data.social.length > 0" class="flex flex-wrap gap-3">
                        <li v-for="link in section.data.social" :key="link.network">
                            <a
                                :href="link.url"
                                :target="link.network === 'email' ? undefined : '_blank'"
                                :rel="link.network === 'email' ? undefined : 'noopener noreferrer'"
                                class="inline-flex min-h-11 items-center gap-2 rounded-control border border-sand-300 bg-white px-3 text-sm font-medium text-ink-800 transition-colors hover:border-primary-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100"
                            >
                                <component
                                    :is="link.network === 'email' ? Mail : Globe"
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{
                                    link.network === 'email'
                                        ? t('engage.social.write_to_us')
                                        : t(`engage.social.networks.${link.network}`)
                                }}
                                <span v-if="link.network !== 'email'" class="sr-only">{{
                                    t('engage.details.new_tab')
                                }}</span>
                            </a>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-ink-600 dark:text-ink-300">{{ t('engage.social.empty_state') }}</p>

                    <div v-if="section.data.video" class="flex flex-col gap-2">
                        <h4 class="font-semibold text-ink-900 dark:text-sand-50">
                            {{ t('engage.social.latest_video') }}
                        </h4>
                        <VideoFacade
                            :url="section.data.video.url"
                            :title="t('engage.social.latest_video')"
                            :poster="null"
                        />
                    </div>
                </section>
            </div>
        </div>
    </SectionShell>
</template>
