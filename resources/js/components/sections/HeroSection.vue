<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { useIntersectionObserver } from '@vueuse/core';
import { computed, ref } from 'vue';
import LandingButton from '@/components/landing/LandingButton.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { track } from '@/lib/tracking';
import type { ImageSource, PublicPageKey, PublicSection } from '@/types';

/**
 * Home page headline (contract §3.2 `hero`, P3-C), kept minimal: the page's only `h1` (headline of the A/B variant
 * chosen on the server), one supporting sentence (the variant's explanation, else the promise), at most two calls to
 * action and the cover image (the LCP image, preloaded). The presenter still sends the video, images, phone
 * screens, counters and trust line edited in the admin; this component no longer draws them.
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
}

const props = defineProps<{
    section: PublicSection<HeroData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const page = usePage();

const data = computed(() => props.section.data);
const user = computed(() => page.props.auth.user);
const headingId = computed(() => `${props.section.anchor ?? props.section.id}-heading`);
const supporting = computed(() => data.value.explanation || data.value.promise);

/** The shell renders the anchor and spacing only: the hero draws its own header around the `h1`. */
const shell = computed<PublicSection<HeroData>>(() => ({
    ...props.section,
    eyebrow: null,
    heading: null,
    intro: null,
}));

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
            class="grid gap-10 lg:grid-cols-[minmax(0,7fr)_minmax(0,5fr)] lg:items-center"
            :aria-labelledby="headingId"
            role="group"
        >
            <div class="flex flex-col items-start gap-6">
                <h1
                    :id="headingId"
                    class="max-w-3xl text-4xl leading-tight font-bold text-balance text-ink-900 sm:text-5xl dark:text-sand-50"
                >
                    {{ data.headline }}
                </h1>

                <p v-if="supporting" class="max-w-2xl text-lg leading-relaxed text-ink-600 dark:text-ink-300">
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
            </div>

            <div class="overflow-hidden rounded-xl border border-sand-200 dark:border-ink-800">
                <ResponsiveImage
                    :image="data.poster"
                    loading="eager"
                    fetchpriority="high"
                    preload
                    sizes="(min-width: 1024px) 40vw, 100vw"
                    img-class="aspect-[4/3] size-full object-cover"
                    class="block"
                />
            </div>
        </div>
    </SectionShell>
</template>
