<script setup lang="ts">
import { HeartHandshake, Medal, Rocket, Trophy } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import Card from '@/components/ui/Card.vue';
import { useLocale } from '@/composables/useLocale';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Public MFI incubator page `/incubator` (Phase 7 contract §8.3, ADR P7-G): a short explainer of the five stages and the
 * winners of closed pitch days whose journey is public (venture, tagline, pitch day, rank, social-enterprise badge; no
 * personal names).
 */
interface Stage {
    value: string;
    label: string;
}

interface Winner {
    uuid: string;
    venture: string;
    tagline: string | null;
    pitch_day: string;
    held_on: string;
    rank: number | null;
    is_social_enterprise: boolean;
}

defineProps<{
    stages: Stage[];
    winners: Winner[];
}>();

const { t } = useI18n();
const { formatNumber } = useLocale();
</script>

<template>
    <PublicLayout :title="t('incubator.title')">
        <section class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">
                    {{ t('incubator.title') }}
                </h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('incubator.intro') }}</p>
            </header>

            <section class="flex flex-col gap-4" aria-labelledby="incubator-stages">
                <h2 id="incubator-stages" class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                    {{ t('incubator.stages_title') }}
                </h2>
                <ol role="list" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <li v-for="(stage, index) in stages" :key="stage.value" :data-stage="stage.value">
                        <Card class="flex h-full flex-col gap-2">
                            <span class="text-sm font-semibold text-primary-700 dark:text-primary-300">
                                {{ formatNumber(index + 1) }}
                            </span>
                            <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ stage.label }}</h3>
                            <p class="text-sm leading-relaxed text-ink-700 dark:text-ink-200">
                                {{ t(`incubator.stages.${stage.value}`) }}
                            </p>
                        </Card>
                    </li>
                </ol>
            </section>

            <section class="flex flex-col gap-4" aria-labelledby="incubator-winners">
                <h2 id="incubator-winners" class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                    {{ t('incubator.winners_title') }}
                </h2>

                <Card v-if="winners.length === 0" class="flex flex-col items-start gap-4">
                    <Rocket class="size-10 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                    <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ t('incubator.empty') }}</p>
                </Card>

                <ul v-else role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="winner in winners" :key="winner.uuid" :data-winner="winner.uuid">
                        <Card class="flex h-full flex-col gap-3">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2.5 py-0.5 font-semibold text-primary-800 dark:bg-primary-950 dark:text-primary-200"
                                >
                                    <Trophy class="size-4 shrink-0" aria-hidden="true" />
                                    {{ t('incubator.rank', { rank: formatNumber(winner.rank ?? 0) }) }}
                                </span>
                                <span
                                    v-if="winner.is_social_enterprise"
                                    class="inline-flex items-center gap-1 rounded-full bg-sand-100 px-2.5 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                                >
                                    <HeartHandshake class="size-4 shrink-0" aria-hidden="true" />
                                    {{ t('incubator.social_enterprise') }}
                                </span>
                            </div>

                            <h3 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ winner.venture }}</h3>

                            <p v-if="winner.tagline" class="leading-relaxed text-ink-700 dark:text-ink-200">
                                {{ winner.tagline }}
                            </p>

                            <p class="mt-auto flex items-center gap-2 text-sm text-ink-600 dark:text-ink-300">
                                <Medal class="size-4 shrink-0" aria-hidden="true" />
                                <span>{{ winner.pitch_day }} · {{ winner.held_on }}</span>
                            </p>
                        </Card>
                    </li>
                </ul>
            </section>
        </section>
    </PublicLayout>
</template>
