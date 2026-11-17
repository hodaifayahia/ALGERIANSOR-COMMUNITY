<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight, Smartphone } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import LandingButton from '@/components/landing/LandingButton.vue';
import AnimatedCounter from '@/components/site/AnimatedCounter.vue';
import BackgroundVideo from '@/components/site/BackgroundVideo.vue';
import PhoneMockup from '@/components/site/PhoneMockup.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { track } from '@/lib/tracking';
import type { ImageSource, PublicPageKey, PublicSection } from '@/types';

/**
 * Home page headline (contract §3.2 `hero`, P3-C): the page's only `h1` (headline of the A/B variant chosen on the
 * server), promise, calls to action, trust line (the University of Ghardaïa as text until its logo is uploaded),
 * live counters and phone mockups over the cover image (the LCP image, preloaded) or the muted background video.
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
    app_status: 'available' | 'prerelease';
    video_label: string | null;
    poster: ImageSource;
    video: { sources: { src: string; type: string }[]; captions: string | null } | null;
    images: ImageSource[];
    screens: { key: string; image: ImageSource }[];
    counters: { key: string; value: number; label: string }[];
    counters_source: 'live' | 'showcase' | null;
    university: { name: string; short_name: string | null; url: string | null; logo: string | null };
    company_name: string | null;
}

const props = defineProps<{
    section: PublicSection<HeroData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const page = usePage();

const data = computed(() => props.section.data);
const user = computed(() => page.props.auth.user);
const headingId = computed(() => `${props.section.anchor ?? props.section.id}-heading`);

/** The shell renders the anchor and spacing only: the hero draws its own header around the `h1`. */
const shell = computed<PublicSection<HeroData>>(() => ({
    ...props.section,
    eyebrow: null,
    heading: null,
    intro: null,
}));

const screens = computed(() =>
    data.value.screens.map((screen) => {
        const label = t(`landing.hero.screens.${screen.key}`);

        return {
            key: screen.key,
            label,
            image: { ...screen.image, alt: screen.image.alt || t('landing.hero.mockup_alt', { screen: label }) },
        };
    }),
);

const root = ref<HTMLElement | null>(null);
const { stop } = useIntersectionObserver(root, ([entry]) => {
    if (entry?.isIntersecting && !props.preview) {
        track('hero_impression', { placement: 'hero', variant: data.value.variant });
        stop();
    }
});
</script>

<template>
    <SectionShell :section="shell" width="wide">
        <div
            ref="root"
            class="relative isolate overflow-hidden rounded-[2rem] bg-ink-950 text-white shadow-card"
            :aria-labelledby="headingId"
            role="group"
        >
            <div class="absolute inset-0 [&_button]:top-3 [&_button]:bottom-auto [&_button]:z-20">
                <BackgroundVideo
                    v-if="data.video"
                    :sources="data.video.sources"
                    :poster="data.poster"
                    :label="data.video_label || t('landing.hero.background_video')"
                    :captions="data.video.captions"
                    preload
                    class="size-full"
                />
                <ResponsiveImage
                    v-else
                    :image="data.poster"
                    loading="eager"
                    fetchpriority="high"
                    preload
                    sizes="100vw"
                    img-class="size-full object-cover opacity-55"
                    class="block size-full"
                    aria-hidden="true"
                />
                <div
                    class="absolute inset-0 bg-linear-to-t from-ink-950 via-ink-950/85 to-ink-950/40"
                    aria-hidden="true"
                />
                <div class="absolute inset-0 bg-zellige opacity-20 brightness-0 invert" aria-hidden="true" />
            </div>

            <div
                class="relative grid gap-10 px-5 py-12 sm:px-10 sm:py-16 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:items-center lg:px-14 lg:py-20"
            >
                <div class="flex flex-col gap-6">
                    <p
                        v-if="section.eyebrow"
                        class="inline-flex w-fit items-center gap-2 rounded-full border border-white/25 bg-white/10 px-3 py-1 text-sm font-semibold text-sand-50 backdrop-blur"
                    >
                        <span class="size-2 rounded-full bg-accent-400" aria-hidden="true" />
                        {{ section.eyebrow }}
                    </p>

                    <h1
                        :id="headingId"
                        class="font-display text-4xl leading-tight text-balance sm:text-5xl lg:text-6xl"
                    >
                        {{ data.headline }}
                    </h1>

                    <p v-if="data.explanation" class="text-lg font-semibold text-sand-100 sm:text-xl">
                        {{ data.explanation }}
                    </p>
                    <p v-if="data.promise" class="max-w-2xl text-base leading-relaxed text-sand-200 sm:text-lg">
                        {{ data.promise }}
                    </p>

                    <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                        <LandingButton
                            v-if="user && data.primary_cta_signed_in"
                            :href="user.home_url"
                            :event="null"
                            download
                            variant="accent"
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
                            variant="accent"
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
                            variant="ghost"
                            class="border border-white/30 text-white hover:bg-white/10 dark:text-white dark:hover:bg-white/10"
                        >
                            <Smartphone class="size-5" aria-hidden="true" />
                            {{ data.secondary_cta }}
                        </LandingButton>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-sand-200">
                        <span>{{ t('landing.hero.trust.in_partnership_with') }}</span>
                        <component
                            :is="data.university.url ? 'a' : 'span'"
                            :href="data.university.url ?? undefined"
                            :rel="data.university.url ? 'noopener' : undefined"
                            class="inline-flex items-center gap-2 font-semibold text-white"
                        >
                            <img
                                v-if="data.university.logo"
                                :src="data.university.logo"
                                :alt="t('landing.hero.trust.university_logo_alt')"
                                class="h-8 w-auto rounded bg-white p-0.5"
                                width="32"
                                height="32"
                                loading="lazy"
                                decoding="async"
                            />
                            <span>{{ data.university.name }}</span>
                        </component>
                        <span v-if="data.company_name" class="font-semibold text-white" dir="ltr">
                            {{ data.company_name }}
                        </span>
                    </div>
                </div>

                <div class="relative hidden min-h-80 items-end justify-center sm:flex">
                    <ul v-if="data.images.length" class="grid w-full max-w-md grid-cols-2 gap-3">
                        <li
                            v-for="(image, index) in data.images"
                            :key="index"
                            class="overflow-hidden rounded-2xl ring-1 ring-white/20"
                            :class="index % 2 === 1 ? 'translate-y-6' : ''"
                        >
                            <ResponsiveImage
                                :image="image"
                                sizes="(min-width: 1024px) 220px, 40vw"
                                img-class="aspect-[4/5] size-full object-cover"
                            />
                        </li>
                    </ul>
                    <ul v-else-if="screens.length" class="flex items-end justify-center gap-4">
                        <li
                            v-for="(screen, index) in screens"
                            :key="screen.key"
                            :class="[
                                index === 1 ? 'z-10 -mb-2 scale-105' : 'opacity-90',
                                index === 2 ? 'hidden lg:block' : '',
                            ]"
                        >
                            <PhoneMockup :image="screen.image" :label="screen.label" />
                        </li>
                    </ul>
                </div>
            </div>

            <div
                v-if="data.counters.length"
                class="relative border-t border-white/15 bg-ink-950/60 px-5 py-6 backdrop-blur sm:px-10 lg:px-14"
            >
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <h2 class="text-sm font-semibold text-sand-200">{{ t('landing.hero.trust.counters_label') }}</h2>
                    <span
                        v-if="data.counters_source === 'showcase'"
                        class="rounded-full bg-accent-400 px-2 py-0.5 text-xs font-semibold text-ink-950"
                    >
                        {{ t('landing.common.demo_badge') }}
                    </span>
                </div>
                <ul class="grid grid-cols-2 gap-6 md:grid-cols-4">
                    <li v-for="counter in data.counters" :key="counter.key" class="[&_span]:text-white">
                        <AnimatedCounter :value="counter.value" :label="counter.label" format="compact" />
                    </li>
                </ul>
            </div>
        </div>
    </SectionShell>
</template>
