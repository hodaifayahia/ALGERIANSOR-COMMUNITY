<script setup lang="ts">
import { Pause, Play } from '@lucide/vue';
import { useNetwork } from '@vueuse/core';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { prefersReducedMotion } from '@/composables/useMotion';
import ResponsiveImage from './ResponsiveImage.vue';
import type { ImageSource } from '@/types';

/**
 * Muted, looping background video of the hero (contract §10.3).
 *
 * The poster is rendered first, server-side and eagerly (the LCP image; `preload` lets the hero emit its typed
 * preload through ResponsiveImage). The `<video preload="none">` is injected only after the page has loaded and
 * the browser is idle, and only when data saving is off, the connection is 4G (or unknown on a screen at least
 * 1024 px wide) and motion is allowed. Once it plays, a visible pause / play button controls it (WCAG 2.2.2); it
 * sits above later siblings of the consumer (`z-10`).
 * The wrapper is an image for assistive technologies, described by `label`; without a label it is decorative and
 * hidden from them (an image role with an empty name fails axe `role-img-alt`).
 */
const props = withDefaults(
    defineProps<{
        sources: { src: string; type: string }[];
        poster: ImageSource;
        label: string;
        captions?: string | null;
        preload?: boolean;
        imgClass?: string;
    }>(),
    {
        captions: null,
        preload: false,
        imgClass: 'size-full object-cover',
    },
);

const { t } = useI18n();
const { saveData, effectiveType } = useNetwork();

const imageAttributes = computed((): Record<string, string> => {
    if (props.label.trim() !== '') {
        return { role: 'img', 'aria-label': props.label };
    }

    return { 'aria-hidden': 'true' };
});
const video = useTemplateRef<HTMLVideoElement>('video');

const enabled = ref(false);
const visible = ref(false);
const paused = ref(false);

let idleHandle: number | null = null;
let timeoutHandle: ReturnType<typeof setTimeout> | null = null;

function connectionAllowsVideo(): boolean {
    if (saveData.value === true) {
        return false;
    }

    if (effectiveType.value !== undefined) {
        return effectiveType.value === '4g';
    }

    return window.matchMedia('(min-width: 1024px)').matches;
}

async function start(): Promise<void> {
    if (props.sources.length === 0 || prefersReducedMotion() || !connectionAllowsVideo()) {
        return;
    }

    enabled.value = true;
    await nextTick();

    try {
        await video.value?.play();
    } catch {
        // Autoplay refused (power saving, browser policy): the poster stays, which is the intended fallback.
        enabled.value = false;
    }
}

function scheduleStart(): void {
    if ('requestIdleCallback' in window) {
        idleHandle = window.requestIdleCallback(() => void start(), { timeout: 3000 });
    } else {
        timeoutHandle = setTimeout(() => void start(), 1500);
    }
}

function onLoad(): void {
    scheduleStart();
}

function toggle(): void {
    if (!video.value) {
        return;
    }

    if (video.value.paused) {
        void video.value.play();
        paused.value = false;
    } else {
        video.value.pause();
        paused.value = true;
    }
}

onMounted(() => {
    if (document.readyState === 'complete') {
        scheduleStart();
    } else {
        window.addEventListener('load', onLoad, { once: true });
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('load', onLoad);

    if (idleHandle !== null && 'cancelIdleCallback' in window) {
        window.cancelIdleCallback(idleHandle);
    }

    if (timeoutHandle !== null) {
        clearTimeout(timeoutHandle);
    }
});
</script>

<template>
    <div class="relative overflow-hidden">
        <div v-bind="imageAttributes" class="size-full">
            <ResponsiveImage
                :image="poster"
                loading="eager"
                fetchpriority="high"
                :preload="preload"
                :img-class="imgClass"
            />
            <video
                v-if="enabled"
                ref="video"
                muted
                loop
                playsinline
                preload="none"
                aria-hidden="true"
                :class="[
                    'absolute inset-0 size-full object-cover transition-opacity duration-700',
                    visible ? 'opacity-100' : 'opacity-0',
                ]"
                @playing="visible = true"
            >
                <source v-for="source in sources" :key="source.src" :src="source.src" :type="source.type" />
                <track v-if="captions" kind="captions" :src="captions" default />
            </video>
        </div>
        <button
            v-if="enabled && visible"
            type="button"
            class="absolute end-3 bottom-3 z-10 inline-flex size-10 items-center justify-center rounded-full bg-ink-950/70 text-white backdrop-blur hover:bg-ink-950/85"
            :aria-label="paused ? t('ui.video_play') : t('ui.video_pause')"
            @click="toggle"
        >
            <Play v-if="paused" class="size-5" aria-hidden="true" />
            <Pause v-else class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
