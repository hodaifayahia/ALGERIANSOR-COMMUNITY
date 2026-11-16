<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Award, HandHeart, Lightbulb } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { mirrorClass } from '@/composables/useDirection';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';

/**
 * Minimal home page of Phase 1: the product promise (GeneralSettings tagline), the hero texts of
 * HomepageSettings and the three ASR pillars. Phase 2 builds the full landing page.
 */
defineProps<{
    hero: {
        title: string;
        subtitle: string;
        primary_cta: string;
        secondary_cta: string;
    };
}>();

const { t } = useI18n();
const page = usePage();

const app = computed(() => page.props.app);
const user = computed(() => page.props.auth.user);

const pillars = [
    { key: 'learn', icon: Lightbulb, tone: 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300' },
    {
        key: 'act',
        icon: HandHeart,
        tone: 'bg-secondary-50 text-secondary-700 dark:bg-secondary-950 dark:text-secondary-300',
    },
    { key: 'prove', icon: Award, tone: 'bg-accent-50 text-accent-800 dark:bg-accent-950 dark:text-accent-200' },
] as const;

/** Decorative mosaic in brand colours, a nod to the zellige of the M'zab valley. */
const mosaic = [
    'bg-primary-600',
    'bg-sand-200 dark:bg-ink-800',
    'bg-accent-400',
    'bg-secondary-700',
    'bg-sand-100 dark:bg-ink-900',
    'bg-primary-300',
    'bg-secondary-500',
    'bg-sand-200 dark:bg-ink-800',
    'bg-accent-500',
    'bg-primary-800',
    'bg-sand-100 dark:bg-ink-900',
    'bg-secondary-300',
    'bg-sand-200 dark:bg-ink-800',
    'bg-primary-500',
    'bg-accent-300',
    'bg-secondary-800',
];
</script>

<template>
    <PublicLayout>
        <section class="relative overflow-hidden" aria-labelledby="hero-heading">
            <div class="pointer-events-none absolute inset-0 bg-zellige opacity-70" aria-hidden="true" />

            <div
                class="relative mx-auto grid max-w-7xl gap-12 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:items-center lg:px-8 lg:py-28"
            >
                <div class="flex flex-col gap-6">
                    <p
                        class="inline-flex w-fit items-center gap-2 rounded-full border border-primary-200 bg-white/80 px-3 py-1 text-sm font-semibold text-primary-800 dark:border-primary-800 dark:bg-ink-900/80 dark:text-primary-200"
                    >
                        <span class="size-2 rounded-full bg-accent-500" aria-hidden="true" />
                        {{ t('home.eyebrow') }}
                    </p>

                    <h1
                        id="hero-heading"
                        class="font-display text-4xl leading-tight text-ink-900 sm:text-5xl lg:text-6xl dark:text-sand-50"
                    >
                        {{ app.tagline }}
                    </h1>

                    <p class="text-xl font-semibold text-ink-800 sm:text-2xl dark:text-sand-100">{{ hero.title }}</p>
                    <p class="max-w-2xl text-lg leading-relaxed text-ink-600 dark:text-ink-300">{{ hero.subtitle }}</p>

                    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <Button v-if="user" :href="user.home_url" external size="lg">
                            {{ t('home.my_space') }}
                            <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                        </Button>
                        <Button v-else :href="`${routes.register}?type=student`" size="lg">
                            {{ hero.primary_cta }}
                            <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                        </Button>
                        <Button href="#discover" external variant="outline" size="lg">{{ hero.secondary_cta }}</Button>
                    </div>

                    <p class="text-sm font-medium text-ink-600 dark:text-ink-300">{{ t('brand.partnership') }}</p>
                </div>

                <div class="hidden sm:block" aria-hidden="true">
                    <div
                        class="mx-auto grid max-w-sm rotate-3 grid-cols-4 gap-3 rounded-[2rem] bg-white/70 p-4 shadow-card dark:bg-ink-900/70"
                    >
                        <span
                            v-for="(tile, index) in mosaic"
                            :key="index"
                            :class="['aspect-square rounded-2xl', tile]"
                        />
                    </div>
                </div>
            </div>
        </section>

        <section
            id="discover"
            class="scroll-mt-20 bg-white py-16 sm:py-20 dark:bg-ink-900"
            aria-labelledby="pillars-heading"
        >
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mx-auto mb-10 flex max-w-3xl flex-col gap-3 text-center">
                    <h2 id="pillars-heading" class="text-3xl font-bold tracking-tight text-ink-900 dark:text-sand-50">
                        {{ t('home.pillars.heading') }}
                    </h2>
                    <p class="text-lg text-ink-600 dark:text-ink-300">{{ t('home.pillars.description') }}</p>
                </div>

                <ul class="grid gap-5 md:grid-cols-3">
                    <li v-for="pillar in pillars" :key="pillar.key">
                        <Card class="flex h-full flex-col gap-4 bg-sand-50 dark:bg-ink-950">
                            <span :class="['flex size-12 items-center justify-center rounded-2xl', pillar.tone]">
                                <component :is="pillar.icon" class="size-6" aria-hidden="true" />
                            </span>
                            <h3 class="text-xl font-bold text-ink-900 dark:text-sand-50">
                                {{ t(`home.pillars.${pillar.key}.title`) }}
                            </h3>
                            <p class="leading-relaxed text-ink-600 dark:text-ink-300">
                                {{ t(`home.pillars.${pillar.key}.text`) }}
                            </p>
                        </Card>
                    </li>
                </ul>
            </div>
        </section>

        <section v-if="!user" class="py-16 sm:py-20" aria-labelledby="cta-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div
                    class="relative overflow-hidden rounded-[2rem] bg-linear-to-br from-primary-700 to-secondary-800 px-6 py-12 text-white sm:px-12"
                >
                    <div
                        class="pointer-events-none absolute inset-0 bg-zellige opacity-70 brightness-0 invert"
                        aria-hidden="true"
                    />
                    <div
                        class="relative flex flex-col items-start gap-5 md:flex-row md:items-center md:justify-between"
                    >
                        <div class="flex max-w-2xl flex-col gap-2">
                            <h2 id="cta-heading" class="text-2xl font-bold sm:text-3xl">{{ t('home.cta.heading') }}</h2>
                            <p class="text-lg text-primary-50">{{ t('home.cta.text') }}</p>
                        </div>
                        <Button :href="routes.register" variant="accent" size="lg">{{ t('home.cta.button') }}</Button>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
