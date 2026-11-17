<script setup lang="ts">
import { CalendarDays, MapPin, Users, Video } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { useLocale } from '@/composables/useLocale';
import { usePublicSite } from '@/composables/usePublicSite';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Public events (Phases 5-6 contract §8.4, ADR P56-K): the published public upcoming events of the public institution,
 * soonest first, as cards (date, title, type, format and place, seats left). Visitors register after signing in.
 */
interface PublicEvent {
    uuid: string;
    title: string;
    summary: string | null;
    type: string;
    format: 'on_site' | 'online' | 'hybrid';
    format_label: string;
    starts_at: string;
    ends_at: string;
    location: string | null;
    seats_left: number | null;
    registration_open: boolean;
}

defineProps<{
    events: PublicEvent[];
}>();

const { t } = useI18n();
const { formatDate, formatNumber } = useLocale();
const { url } = usePublicSite();
</script>

<template>
    <PublicLayout :title="t('events.title')">
        <section class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('events.title') }}</h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('events.intro') }}</p>
            </header>

            <Card v-if="events.length === 0" class="flex flex-col items-start gap-4">
                <CalendarDays class="size-10 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ t('events.empty') }}</p>
                <Button :href="url('login')" variant="outline">{{ t('events.login_cta') }}</Button>
            </Card>

            <ul v-else role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="event in events" :key="event.uuid" :data-event="event.uuid">
                    <Card class="flex h-full flex-col gap-4">
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <time
                                :datetime="event.starts_at"
                                class="font-semibold text-primary-700 dark:text-primary-300"
                            >
                                {{ formatDate(event.starts_at, { dateStyle: 'full', timeStyle: 'short' }) }}
                            </time>
                            <span
                                class="rounded-full bg-sand-100 px-2.5 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                            >
                                {{ event.type }}
                            </span>
                        </div>

                        <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ event.title }}</h2>

                        <p v-if="event.summary" class="leading-relaxed text-ink-700 dark:text-ink-200">
                            {{ event.summary }}
                        </p>

                        <ul class="mt-auto flex flex-col gap-2 text-sm text-ink-700 dark:text-ink-200">
                            <li class="flex items-center gap-2">
                                <Video v-if="event.format === 'online'" class="size-4 shrink-0" aria-hidden="true" />
                                <MapPin v-else class="size-4 shrink-0" aria-hidden="true" />
                                <span>{{ event.location ?? event.format_label }}</span>
                                <span v-if="event.location" class="text-ink-500 dark:text-ink-400"
                                    >({{ event.format_label }})</span
                                >
                            </li>
                            <li class="flex items-center gap-2">
                                <Users class="size-4 shrink-0" aria-hidden="true" />
                                <span v-if="event.seats_left === null">{{ t('events.unlimited_seats') }}</span>
                                <span v-else-if="event.seats_left === 0">{{ t('events.full') }}</span>
                                <span v-else>{{
                                    t('events.seats_left', { count: formatNumber(event.seats_left) })
                                }}</span>
                            </li>
                        </ul>

                        <Button v-if="event.registration_open" :href="url('login')" class="self-start">
                            {{ t('events.login_cta') }}
                        </Button>
                        <p v-else class="text-sm font-medium text-ink-600 dark:text-ink-300">
                            {{ t('events.registration_closed') }}
                        </p>
                    </Card>
                </li>
            </ul>
        </section>
    </PublicLayout>
</template>
