<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, GraduationCap, HandHeart, Pause, Play } from '@lucide/vue';
import { useDocumentVisibility, useIntersectionObserver, useIntervalFn, usePreferredReducedMotion } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingButton from '@/components/landing/LandingButton.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { illustratedAvatarUrl } from '@/lib/avatars';
import { track } from '@/lib/tracking';
import type { ImageSource, PublicPageKey, PublicSection } from '@/types';

/**
 * Home page headline (contract §3.2 `hero`, P3-C): the page's only `h1` (headline of the A/B variant chosen on the
 * server), one supporting sentence, at most two calls to action and the cover image (the LCP image, preloaded),
 * framed by a Mozabite arch.
 *
 * A headline written "lead: word, word, word" (the seeded "… : learn it, live it, prove it") shows its lead and one
 * word at a time, each word paired with one pillar of the programme (learn, live, prove) on the card over the cover.
 * Screen readers get the whole headline once. The rotation pauses on hover or focus, in a hidden tab, with the pause
 * button or once a pillar is chosen (WCAG 2.2.2), and never starts with reduced motion. Other headlines show as written.
 */
interface HeroData {
    variant: 'a' | 'b';
    headline: string;
    explanation: string | null;
    promise: string | null;
    primary_cta: string | null;
    primary_cta_signed_in: string | null;
    primary_href: string | null;
    secondary_cta: string | null;
    secondary_href: string | null;
    poster: ImageSource;
    university?: { name: string } | null;
    company_name?: string | null;
}

const props = defineProps<{
    section: PublicSection<HeroData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const ROTATION_MS = 3800;

const PILLARS = [
    { key: 'learn', icon: GraduationCap },
    { key: 'live', icon: HandHeart },
    { key: 'prove', icon: BadgeCheck },
] as const;

/** Illustrated members beside the partnership line (public/images/avatars). */
const COMMUNITY_AVATARS = [7, 1, 4];

const page = usePage();
const { t } = useI18n();

const data = computed(() => props.section.data);
const user = computed(() => page.props.auth.user);
const headingId = computed(() => `${props.section.anchor ?? props.section.id}-heading`);
const supporting = computed(() => data.value.explanation || data.value.promise);
const eyebrow = computed(() => props.section.eyebrow);

/** The shell renders the anchor and spacing only: the hero draws its own header around the `h1`. */
const shell = computed<PublicSection<HeroData>>(() => ({
    ...props.section,
    eyebrow: null,
    heading: null,
    intro: null,
}));

/**
 * "Lead: word, word, word" → the lead (with its colon) and the words; any other headline has no rotating words.
 */
function splitHeadline(headline: string): { lead: string; words: string[] } {
    const match = headline.match(/^(.+?\s?[:：])\s*(.+)$/u);

    if (!match) {
        return { lead: headline, words: [] };
    }

    const words = match[2]
        .split(/\s*[،,]\s*/u)
        .map((word) => word.trim().replace(/[.!?؟]+$/u, ''))
        .filter((word) => word !== '');

    return words.length > 1 ? { lead: match[1], words } : { lead: headline, words: [] };
}

const parts = computed(() => splitHeadline(data.value.headline));
const rotates = computed(() => parts.value.words.length > 1);

const reducedMotion = usePreferredReducedMotion();
const visibility = useDocumentVisibility();
const canAnimate = computed(() => reducedMotion.value !== 'reduce');

const step = ref(0);
const pausedByVisitor = ref(false);
const hovering = ref(false);
const filling = ref(false);

const word = computed(() => parts.value.words[step.value % Math.max(parts.value.words.length, 1)] ?? '');
const pillarIndex = computed(() => step.value % PILLARS.length);
const pillar = computed(() => PILLARS[pillarIndex.value]);

const running = computed(
    () => canAnimate.value && !pausedByVisitor.value && !hovering.value && visibility.value === 'visible',
);

const partnership = computed(() => {
    const university = data.value.university?.name;
    const company = data.value.company_name;

    return university && company ? t('landing.hero.partnership', { university, company }) : null;
});

/** Restarts the progress bar of the current pillar from empty, one frame after it was reset. */
function restartProgress(): void {
    filling.value = false;

    void nextTick(() => {
        requestAnimationFrame(() => {
            filling.value = running.value;
        });
    });
}

const { pause, resume } = useIntervalFn(
    () => {
        step.value += 1;
        restartProgress();
    },
    ROTATION_MS,
    { immediate: false },
);

watch(
    running,
    (isRunning) => {
        if (isRunning) {
            resume();
        } else {
            pause();
        }

        restartProgress();
    },
    { immediate: true },
);

function choosePillar(index: number): void {
    step.value = index;
    pausedByVisitor.value = true;
}

function toggleRotation(): void {
    pausedByVisitor.value = !pausedByVisitor.value;
}

function progressStyle(index: number): Record<string, string> {
    if (index !== pillarIndex.value) {
        return { width: '0%' };
    }

    if (!running.value) {
        return { width: '100%' };
    }

    return filling.value
        ? { width: '100%', transition: `width ${ROTATION_MS}ms linear` }
        : { width: '0%', transition: 'none' };
}

const root = ref<HTMLElement | null>(null);
const { stop } = useIntersectionObserver(root, ([entry]) => {
    if (entry?.isIntersecting && !props.preview) {
        track('hero_impression', { placement: 'hero', variant: data.value.variant });
        stop();
    }
});
</script>

<template>
    <SectionShell :section="shell">
        <div
            ref="root"
            class="grid items-center gap-14 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:gap-16"
            :aria-labelledby="headingId"
            role="group"
        >
            <div class="flex flex-col items-start gap-7">
                <p
                    v-if="eyebrow"
                    class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-3.5 py-1.5 text-sm font-semibold text-primary-800 dark:border-primary-800 dark:bg-primary-950 dark:text-primary-200"
                >
                    <span class="size-1.5 rounded-full bg-accent-500" aria-hidden="true" />
                    {{ eyebrow }}
                </p>

                <h1
                    :id="headingId"
                    class="max-w-3xl text-4xl leading-[1.15] font-bold text-balance text-ink-900 sm:text-5xl lg:text-6xl dark:text-sand-50"
                >
                    <template v-if="rotates">
                        <span class="sr-only">{{ data.headline }}</span>
                        <span class="block" aria-hidden="true">{{ parts.lead }}</span>
                        <span
                            class="relative mt-2 inline-block pb-3 text-primary-700 dark:text-primary-300"
                            aria-hidden="true"
                        >
                            <Transition
                                mode="out-in"
                                enter-active-class="transition duration-500 ease-out motion-reduce:transition-none"
                                enter-from-class="translate-y-4 opacity-0"
                                leave-active-class="transition duration-300 ease-in motion-reduce:transition-none"
                                leave-to-class="-translate-y-3 opacity-0"
                            >
                                <span :key="word" class="inline-block">{{ word }}</span>
                            </Transition>
                            <svg
                                :key="`underline-${step}`"
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-3 w-full text-accent-400 dark:text-accent-500"
                                viewBox="0 0 300 12"
                                preserveAspectRatio="none"
                                fill="none"
                            >
                                <path
                                    d="M4 8c48-5 98-6 146-4s100 3 146-2"
                                    stroke="currentColor"
                                    stroke-width="5"
                                    stroke-linecap="round"
                                    pathLength="1"
                                    stroke-dasharray="1"
                                    stroke-dashoffset="0"
                                >
                                    <animate
                                        v-if="canAnimate"
                                        attributeName="stroke-dashoffset"
                                        from="1"
                                        to="0"
                                        dur="0.7s"
                                        fill="freeze"
                                    />
                                </path>
                            </svg>
                        </span>
                    </template>
                    <template v-else>{{ data.headline }}</template>
                </h1>

                <p v-if="supporting" class="max-w-xl text-lg leading-relaxed text-ink-600 dark:text-ink-300">
                    {{ supporting }}
                </p>

                <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row sm:flex-wrap">
                    <LandingButton
                        v-if="user && data.primary_cta_signed_in"
                        :href="user.home_url"
                        :event="null"
                        download
                    >
                        {{ data.primary_cta_signed_in }}
                        <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                    </LandingButton>
                    <LandingButton
                        v-else-if="data.primary_cta && data.primary_href"
                        :href="data.primary_href"
                        placement="hero"
                        :ab-variant="data.variant"
                        event="cta_join"
                    >
                        {{ data.primary_cta }}
                        <ArrowRight class="size-5" :class="mirrorClass" aria-hidden="true" />
                    </LandingButton>
                    <LandingButton
                        v-if="data.secondary_cta && data.secondary_href"
                        :href="data.secondary_href"
                        placement="hero"
                        :ab-variant="data.variant"
                        event="cta_download_app"
                        variant="outline"
                    >
                        {{ data.secondary_cta }}
                    </LandingButton>
                </div>

                <div
                    v-if="partnership"
                    class="flex items-center gap-3 border-t border-sand-200 pt-6 dark:border-ink-800"
                >
                    <span class="flex shrink-0" aria-hidden="true">
                        <img
                            v-for="(preset, index) in COMMUNITY_AVATARS"
                            :key="preset"
                            :src="illustratedAvatarUrl(preset)"
                            alt=""
                            width="40"
                            height="40"
                            loading="lazy"
                            decoding="async"
                            class="size-10 rounded-full bg-sand-100 ring-2 ring-sand-50 dark:bg-ink-800 dark:ring-ink-950"
                            :class="index > 0 ? '-ms-3' : ''"
                        />
                    </span>
                    <p class="text-sm leading-snug text-ink-600 dark:text-ink-300">{{ partnership }}</p>
                </div>
            </div>

            <div
                class="relative isolate mx-auto mb-10 w-full max-w-md sm:max-w-lg lg:mb-0 lg:max-w-none"
                @mouseenter="hovering = true"
                @mouseleave="hovering = false"
                @focusin="hovering = true"
                @focusout="hovering = false"
            >
                <div
                    class="pointer-events-none absolute -inset-6 -z-10 rounded-[3rem] bg-zellige opacity-70"
                    aria-hidden="true"
                />
                <div
                    class="pointer-events-none absolute inset-0 translate-y-4 rounded-t-full rounded-b-[2.5rem] border-2 border-accent-300/80 ltr:translate-x-4 rtl:-translate-x-4 dark:border-accent-500/40"
                    aria-hidden="true"
                />
                <div
                    class="pointer-events-none absolute end-10 -top-3 size-16 rounded-full bg-accent-200 sm:size-20 dark:bg-accent-700/60"
                    aria-hidden="true"
                />

                <div
                    class="relative aspect-square overflow-hidden rounded-t-full rounded-b-[2.5rem] bg-primary-900 shadow-2xl ring-1 shadow-primary-950/20 ring-ink-900/10 dark:ring-white/10"
                >
                    <ResponsiveImage
                        :image="data.poster"
                        loading="eager"
                        fetchpriority="high"
                        preload
                        sizes="(min-width: 1024px) 42vw, 92vw"
                        img-class="size-full object-cover"
                        class="block size-full"
                    />
                </div>

                <div
                    class="absolute start-0 -bottom-10 w-[min(22rem,92%)] rounded-2xl bg-white p-4 shadow-xl ring-1 shadow-ink-900/10 ring-ink-900/5 sm:-start-8 dark:bg-ink-900 dark:ring-white/10"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-200"
                            aria-hidden="true"
                        >
                            <component :is="pillar.icon" class="size-5" />
                        </span>
                        <Transition
                            mode="out-in"
                            enter-active-class="transition duration-400 ease-out motion-reduce:transition-none"
                            enter-from-class="translate-y-2 opacity-0"
                            leave-active-class="transition duration-200 ease-in motion-reduce:transition-none"
                            leave-to-class="opacity-0"
                        >
                            <div :key="pillar.key" class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-accent-700 dark:text-accent-300">
                                    {{ t(`landing.hero.pillars.${pillar.key}.label`) }}
                                </p>
                                <p class="mt-0.5 font-semibold text-ink-900 dark:text-sand-50">
                                    {{ t(`landing.hero.pillars.${pillar.key}.title`) }}
                                </p>
                                <p class="mt-1 text-sm leading-snug text-ink-600 dark:text-ink-300">
                                    {{ t(`landing.hero.pillars.${pillar.key}.text`) }}
                                </p>
                            </div>
                        </Transition>
                    </div>

                    <div class="mt-3 flex items-center gap-1.5">
                        <div
                            class="flex flex-1 items-center gap-1.5"
                            role="group"
                            :aria-label="t('landing.hero.pillars_label')"
                        >
                            <button
                                v-for="(item, index) in PILLARS"
                                :key="item.key"
                                type="button"
                                class="flex-1 rounded-full py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                                :aria-label="t(`landing.hero.pillars.${item.key}.title`)"
                                :aria-pressed="index === pillarIndex"
                                @click="choosePillar(index)"
                            >
                                <span class="block h-1 overflow-hidden rounded-full bg-sand-200 dark:bg-ink-700">
                                    <span
                                        class="block h-full rounded-full bg-primary-600 dark:bg-primary-400"
                                        :style="progressStyle(index)"
                                    />
                                </span>
                            </button>
                        </div>
                        <button
                            v-if="canAnimate"
                            type="button"
                            class="grid size-8 shrink-0 place-items-center rounded-full text-ink-500 hover:bg-sand-100 hover:text-ink-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-ink-300 dark:hover:bg-ink-800"
                            :aria-label="
                                pausedByVisitor ? t('landing.hero.rotation.play') : t('landing.hero.rotation.pause')
                            "
                            @click="toggleRotation"
                        >
                            <Play v-if="pausedByVisitor" class="size-4" aria-hidden="true" />
                            <Pause v-else class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
