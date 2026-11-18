<script setup lang="ts">
import { CalendarDays, MapPin, Quote, Users } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingLink from '@/components/landing/LandingLink.vue';
import EmptyState from '@/components/site/EmptyState.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { useLocale } from '@/composables/useLocale';
import type { ImageSource, PublicPageKey, PublicSection } from '@/types';

/**
 * "Right now" (contract §3.2 `featured_now`): upcoming events, open opportunities and the latest impact story, from
 * the modules once they exist (live) or the badged demo datasets in local/demo environments. Demo items are not
 * links (their pages do not exist yet). Each empty block explains when content will appear.
 */
interface FeaturedEvent {
    key: string;
    title: string;
    summary: string | null;
    date: string | null;
    venue_type: string | null;
    venue: string | null;
    spots_left: number | null;
    image: ImageSource | null;
    url: string | null;
}

interface FeaturedOpportunity {
    key: string;
    title: string;
    summary: string | null;
    deadline: string | null;
    location: string | null;
    spots_left: number | null;
    image: ImageSource | null;
    url: string | null;
}

interface FeaturedStory {
    key: string;
    title: string;
    summary: string | null;
    quote: string | null;
    author_role: string | null;
    metrics: { label: string; value: number }[];
    image: ImageSource | null;
    url: string | null;
}

interface FeaturedNowData {
    events: FeaturedEvent[];
    opportunities: FeaturedOpportunity[];
    story: FeaturedStory | null;
    show: { events: boolean; opportunities: boolean; story: boolean };
    join_href: string | null;
}

const props = defineProps<{
    section: PublicSection<FeaturedNowData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { formatDate, formatNumber } = useLocale();

const data = computed(() => props.section.data);
const isEmpty = computed(() => props.section.source === 'empty');

const decorative = (image: ImageSource): ImageSource => ({ ...image, alt: '' });
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <EmptyState
            v-if="isEmpty"
            icon="calendar-days"
            :text="t('landing.featured_now.events.empty_state')"
            :action="data.join_href ? { label: t('landing.actions.join'), href: data.join_href } : undefined"
        />

        <div v-else class="grid gap-8 lg:grid-cols-3">
            <div v-if="data.show.events" class="flex flex-col gap-4">
                <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">
                    {{ t('landing.featured_now.events.heading') }}
                </h3>
                <ul v-if="data.events.length" class="flex flex-col gap-3">
                    <li
                        v-for="event in data.events"
                        :key="event.key"
                        class="flex gap-4 rounded-xl border border-sand-200 bg-white p-4 dark:border-ink-800 dark:bg-ink-900"
                    >
                        <ResponsiveImage
                            v-if="event.image"
                            :image="decorative(event.image)"
                            sizes="96px"
                            img-class="size-20 shrink-0 rounded-xl object-cover"
                        />
                        <div class="flex min-w-0 flex-col gap-1">
                            <p class="font-semibold text-ink-900 dark:text-sand-50">
                                <LandingLink
                                    v-if="event.url"
                                    :href="event.url"
                                    class="underline-offset-4 hover:underline"
                                >
                                    {{ event.title }}
                                </LandingLink>
                                <template v-else>{{ event.title }}</template>
                            </p>
                            <p
                                v-if="event.date"
                                class="flex items-center gap-1.5 text-sm text-ink-600 dark:text-ink-300"
                            >
                                <CalendarDays class="size-4 shrink-0" aria-hidden="true" />
                                <time :datetime="event.date">{{
                                    formatDate(event.date, { dateStyle: 'medium' })
                                }}</time>
                            </p>
                            <p
                                v-if="event.venue_type === 'online' || event.venue"
                                class="flex items-center gap-1.5 text-sm text-ink-600 dark:text-ink-300"
                            >
                                <MapPin class="size-4 shrink-0" aria-hidden="true" />
                                <span class="truncate">
                                    {{
                                        event.venue_type === 'online'
                                            ? t('landing.featured_now.events.online')
                                            : event.venue
                                    }}
                                </span>
                            </p>
                            <p
                                v-if="event.spots_left !== null"
                                class="flex items-center gap-1.5 text-sm text-ink-600 dark:text-ink-300"
                            >
                                <Users class="size-4 shrink-0" aria-hidden="true" />
                                {{
                                    t('landing.featured_now.events.spots_left', {
                                        count: formatNumber(event.spots_left),
                                    })
                                }}
                            </p>
                        </div>
                    </li>
                </ul>
                <p
                    v-else
                    class="rounded-xl border border-dashed border-sand-300 p-4 text-sm text-ink-600 dark:border-ink-700 dark:text-ink-300"
                >
                    {{ t('landing.featured_now.events.empty_state') }}
                </p>
            </div>

            <div v-if="data.show.opportunities" class="flex flex-col gap-4">
                <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">
                    {{ t('landing.featured_now.opportunities.heading') }}
                </h3>
                <ul v-if="data.opportunities.length" class="flex flex-col gap-3">
                    <li
                        v-for="opportunity in data.opportunities"
                        :key="opportunity.key"
                        class="flex flex-col gap-1 rounded-xl border border-sand-200 bg-white p-4 dark:border-ink-800 dark:bg-ink-900"
                    >
                        <p class="font-semibold text-ink-900 dark:text-sand-50">
                            <LandingLink
                                v-if="opportunity.url"
                                :href="opportunity.url"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ opportunity.title }}
                            </LandingLink>
                            <template v-else>{{ opportunity.title }}</template>
                        </p>
                        <p v-if="opportunity.summary" class="line-clamp-2 text-sm text-ink-600 dark:text-ink-300">
                            {{ opportunity.summary }}
                        </p>
                        <p v-if="opportunity.deadline" class="text-sm font-medium text-ink-700 dark:text-ink-200">
                            {{
                                t('landing.featured_now.opportunities.deadline', {
                                    date: formatDate(opportunity.deadline, { dateStyle: 'medium' }),
                                })
                            }}
                        </p>
                        <p
                            v-if="opportunity.location"
                            class="flex items-center gap-1.5 text-sm text-ink-600 dark:text-ink-300"
                        >
                            <MapPin class="size-4 shrink-0" aria-hidden="true" />
                            {{ opportunity.location }}
                        </p>
                    </li>
                </ul>
                <p
                    v-else
                    class="rounded-xl border border-dashed border-sand-300 p-4 text-sm text-ink-600 dark:border-ink-700 dark:text-ink-300"
                >
                    {{ t('landing.featured_now.opportunities.empty_state') }}
                </p>
            </div>

            <div v-if="data.show.story" class="flex flex-col gap-4">
                <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">
                    {{ t('landing.featured_now.story.heading') }}
                </h3>
                <article
                    v-if="data.story"
                    class="flex flex-col overflow-hidden rounded-xl border border-sand-200 bg-white dark:border-ink-800 dark:bg-ink-900"
                >
                    <ResponsiveImage
                        v-if="data.story.image"
                        :image="decorative(data.story.image)"
                        sizes="(min-width: 1024px) 30vw, 92vw"
                        img-class="aspect-[16/9] h-auto w-full object-cover"
                    />
                    <div class="flex flex-col gap-3 p-5">
                        <p class="text-lg font-bold text-ink-900 dark:text-sand-50">
                            <LandingLink
                                v-if="data.story.url"
                                :href="data.story.url"
                                class="underline-offset-4 hover:underline"
                            >
                                {{ data.story.title }}
                            </LandingLink>
                            <template v-else>{{ data.story.title }}</template>
                        </p>
                        <p v-if="data.story.summary" class="text-sm leading-relaxed text-ink-600 dark:text-ink-300">
                            {{ data.story.summary }}
                        </p>
                        <dl v-if="data.story.metrics.length" class="grid grid-cols-2 gap-3">
                            <div
                                v-for="metric in data.story.metrics"
                                :key="metric.label"
                                class="rounded-xl bg-sand-50 p-3 dark:bg-ink-950"
                            >
                                <dt class="text-xs text-ink-600 dark:text-ink-300">{{ metric.label }}</dt>
                                <dd class="text-xl font-bold text-primary-800 tabular-nums dark:text-primary-200">
                                    {{ formatNumber(metric.value) }}
                                </dd>
                            </div>
                        </dl>
                        <blockquote
                            v-if="data.story.quote"
                            class="flex gap-2 border-s-2 border-sand-300 ps-3 text-sm text-ink-700 dark:border-ink-700 dark:text-ink-200"
                        >
                            <Quote class="size-4 shrink-0 text-ink-400" aria-hidden="true" />
                            <div>
                                <p>{{ data.story.quote }}</p>
                                <footer
                                    v-if="data.story.author_role"
                                    class="mt-1 text-xs text-ink-500 dark:text-ink-400"
                                >
                                    {{ data.story.author_role }}
                                </footer>
                            </div>
                        </blockquote>
                    </div>
                </article>
                <p
                    v-else
                    class="rounded-xl border border-dashed border-sand-300 p-4 text-sm text-ink-600 dark:border-ink-700 dark:text-ink-300"
                >
                    {{ t('landing.featured_now.story.empty_state') }}
                </p>
            </div>
        </div>
    </SectionShell>
</template>
