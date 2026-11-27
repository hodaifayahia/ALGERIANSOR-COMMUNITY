<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Pause, Play } from '@lucide/vue';
import { useDocumentVisibility, useIntersectionObserver, useIntervalFn, usePreferredReducedMotion } from '@vueuse/core';
import { computed, nextTick, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingButton from '@/components/landing/LandingButton.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { illustratedAvatarUrl } from '@/lib/avatars';
import { track } from '@/lib/tracking';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * Home page headline (contract §3.2 `hero`, P3-C, ADR-135): one centred screen, the page's only `h1` (headline of
 * the A/B variant chosen on the server), one supporting sentence and at most two calls to action, standing in a
 * Mozabite arch cut into the brand zellige. No cover image.
 *
 * A headline written "lead: word, word, word" (the seeded "… : learn it, live it, prove it") shows its lead and one
 * word at a time with a drawn underline. Screen readers get the whole headline once. The rotation pauses on hover, in
 * a hidden tab, with the pause button or once a word is chosen (WCAG 2.2.2), and never starts with reduced motion.
 * Other headlines show as written.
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
    university?: { name: string } | null;
    company_name?: string | null;
}

const props = defineProps<{
    section: PublicSection<HeroData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const ROTATION_MS = 3800;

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

const wordIndex = computed(() => step.value % Math.max(parts.value.words.length, 1));
const word = computed(() => parts.value.words[wordIndex.value] ?? '');

const running = computed(
    () =>
        rotates.value &&
        canAnimate.value &&
        !pausedByVisitor.value &&
        !hovering.value &&
        visibility.value === 'visible',
);

const partnership = computed(() => {
    const university = data.value.university?.name;
    const company = data.value.company_name;

    return university && company ? t('landing.hero.partnership', { university, company }) : null;
});

/** Restarts the progress bar of the current word from empty, one frame after it was reset. */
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

function chooseWord(index: number): void {
    step.value = index;
    pausedByVisitor.value = true;
}

function toggleRotation(): void {
    pausedByVisitor.value = !pausedByVisitor.value;
}

function progressStyle(index: number): Record<string, string> {
    if (index !== wordIndex.value) {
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
    <SectionShell :section="shell" class="relative isolate overflow-hidden">
        <div
            ref="root"
            class="flex min-h-[calc(100svh-15rem)] flex-col items-center pt-4 text-center sm:min-h-[calc(100svh-18rem)] sm:pt-0 md:min-h-[calc(100svh-14rem)]"
            :aria-labelledby="headingId"
            role="group"
        >
            <!-- The zellige wall, full width, fading out before the next section. -->
            <div
                class="pointer-events-none absolute inset-0 -z-20 bg-zellige [mask-image:linear-gradient(to_bottom,black_40%,transparent)]"
                aria-hidden="true"
            />

            <div class="flex w-full flex-1 flex-col items-center justify-center">
                <div class="relative flex w-full flex-col items-center gap-7 px-2 sm:px-10">
                    <!-- The arch: an opening in the page colour, drawn twice like a ksar doorway; the section clips its foot. -->
                    <div
                        class="pointer-events-none absolute inset-x-0 -top-14 -bottom-[100vh] -z-10 mx-auto w-full max-w-5xl rounded-t-[50%_8rem] border border-b-0 border-primary-200 bg-sand-50 sm:-top-16 sm:rounded-t-[50%_14rem] dark:border-primary-900 dark:bg-ink-950"
                        aria-hidden="true"
                    >
                        <div
                            class="absolute inset-x-3 top-3 bottom-0 rounded-t-[50%_7.25rem] border border-b-0 border-accent-300/70 sm:rounded-t-[50%_13.25rem] dark:border-accent-700/50"
                        />
                    </div>

                    <p
                        v-if="eyebrow"
                        class="inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-3.5 py-1.5 text-sm font-semibold text-primary-800 dark:border-primary-800 dark:bg-primary-950 dark:text-primary-200"
                    >
                        <span class="size-1.5 rounded-full bg-accent-500" aria-hidden="true" />
                        {{ eyebrow }}
                    </p>

                    <h1
                        :id="headingId"
                        class="max-w-4xl font-bold text-balance text-ink-900 dark:text-sand-50"
                        :class="rotates ? '' : 'text-4xl leading-[1.15] sm:text-5xl lg:text-6xl'"
                        @mouseenter="hovering = true"
                        @mouseleave="hovering = false"
                    >
                        <template v-if="rotates">
                            <span class="sr-only">{{ data.headline }}</span>
                            <span class="block text-3xl leading-[1.2] sm:text-5xl lg:text-6xl" aria-hidden="true">
                                {{ parts.lead }}
                            </span>
                            <span
                                class="relative mt-3 inline-block pb-4 text-5xl leading-[1.15] text-primary-700 sm:mt-4 sm:pb-5 sm:text-7xl lg:text-8xl dark:text-primary-300"
                                aria-hidden="true"
                            >
                                <Transition
                                    mode="out-in"
                                    enter-active-class="transition duration-500 ease-out motion-reduce:transition-none"
                                    enter-from-class="translate-y-6 opacity-0 blur-sm"
                                    leave-active-class="transition duration-300 ease-in motion-reduce:transition-none"
                                    leave-to-class="-translate-y-4 opacity-0 blur-sm"
                                >
                                    <span :key="word" class="inline-block">{{ word }}</span>
                                </Transition>
                                <svg
                                    :key="`underline-${step}`"
                                    class="pointer-events-none absolute inset-x-0 bottom-0 h-3 w-full text-accent-400 sm:h-4 dark:text-accent-500"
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

                    <p
                        v-if="supporting"
                        class="max-w-2xl text-lg leading-relaxed text-ink-600 sm:text-xl dark:text-ink-300"
                    >
                        {{ supporting }}
                    </p>

                    <div class="flex w-full flex-col justify-center gap-3 sm:w-auto sm:flex-row sm:flex-wrap">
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
                </div>
            </div>

            <div
                v-if="partnership || rotates"
                class="mt-12 flex w-full max-w-4xl flex-col items-center gap-4 border-t border-sand-200 px-2 pt-6 sm:flex-row sm:justify-between sm:px-10 dark:border-ink-800"
            >
                <div v-if="partnership" class="flex items-center gap-3">
                    <span class="flex shrink-0" aria-hidden="true">
                        <img
                            v-for="(preset, index) in COMMUNITY_AVATARS"
                            :key="preset"
                            :src="illustratedAvatarUrl(preset)"
                            alt=""
                            width="36"
                            height="36"
                            loading="lazy"
                            decoding="async"
                            class="size-9 rounded-full bg-sand-100 ring-2 ring-sand-50 dark:bg-ink-800 dark:ring-ink-950"
                            :class="index > 0 ? '-ms-3' : ''"
                        />
                    </span>
                    <p class="text-sm leading-snug text-ink-600 dark:text-ink-300">{{ partnership }}</p>
                </div>

                <div v-if="rotates" class="flex items-center gap-1 sm:ms-auto">
                    <div class="flex items-center gap-1" role="group" :aria-label="t('landing.hero.rotation.label')">
                        <button
                            v-for="(item, index) in parts.words"
                            :key="item"
                            type="button"
                            class="rounded-full px-1 py-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                            :aria-label="item"
                            :aria-pressed="index === wordIndex"
                            @click="chooseWord(index)"
                        >
                            <span class="block h-1 w-10 overflow-hidden rounded-full bg-sand-200 dark:bg-ink-700">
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
    </SectionShell>
</template>
