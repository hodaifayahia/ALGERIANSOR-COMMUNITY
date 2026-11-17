<script setup lang="ts">
import { CirclePlay, ExternalLink } from '@lucide/vue';
import { computed, nextTick, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { mirrorClass } from '@/composables/useDirection';
import { cn } from '@/lib/utils';
import ResponsiveImage from './ResponsiveImage.vue';
import type { ImageSource } from '@/types';

/**
 * Click-to-load YouTube video (contract P3-G, §10.3). Nothing is requested from YouTube or Google until the visitor
 * presses the play button: the poster is an admin-uploaded site image (never a YouTube thumbnail URL), and the consent text
 * (`ui.embed_consent.youtube_text`) says what playing does. The click inserts a `www.youtube-nocookie.com` embed
 * with autoplay and moves focus to it; a "Watch on YouTube" link is offered next to the poster as an alternative.
 * A URL without a recognisable video id renders nothing.
 */
const props = defineProps<{
    url: string;
    title: string;
    poster: ImageSource | null;
}>();

const { t } = useI18n();
const playing = ref(false);
const frame = useTemplateRef<HTMLIFrameElement>('frame');

const videoId = computed(() => {
    const match = /(?:youtu\.be\/|[?&]v=|\/embed\/|\/shorts\/|\/live\/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])/.exec(
        props.url,
    );

    return match ? match[1] : null;
});

const embedUrl = computed(() =>
    videoId.value ? `https://www.youtube-nocookie.com/embed/${videoId.value}?autoplay=1&rel=0` : null,
);
const watchUrl = computed(() => (videoId.value ? `https://www.youtube.com/watch?v=${videoId.value}` : null));

async function play(): Promise<void> {
    playing.value = true;
    await nextTick();
    frame.value?.focus();
}
</script>

<template>
    <figure v-if="videoId" class="flex flex-col gap-3">
        <div class="relative aspect-video overflow-hidden rounded-card bg-ink-900 shadow-card">
            <iframe
                v-if="playing && embedUrl"
                ref="frame"
                :src="embedUrl"
                :title="title"
                class="absolute inset-0 size-full"
                allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen
            />
            <template v-else>
                <ResponsiveImage
                    v-if="poster"
                    :image="poster"
                    sizes="(min-width: 1024px) 50vw, 100vw"
                    img-class="absolute inset-0 size-full object-cover"
                />
                <div class="absolute inset-0 bg-ink-950/45" aria-hidden="true" />
                <button
                    type="button"
                    class="absolute inset-0 flex size-full flex-col items-center justify-center gap-3 text-white"
                    @click="play"
                >
                    <CirclePlay
                        class="size-16 drop-shadow-lg transition-transform motion-safe:hover:scale-105 sm:size-20"
                        stroke-width="1.5"
                        aria-hidden="true"
                    />
                    <span class="rounded-full bg-ink-950/70 px-4 py-1.5 text-sm font-semibold">
                        {{ t('ui.embed_consent.play') }}<span class="sr-only">: {{ title }}</span>
                    </span>
                </button>
            </template>
        </div>
        <figcaption class="flex flex-col gap-1.5 text-sm text-ink-600 dark:text-ink-300">
            <span v-if="!playing">{{ t('ui.embed_consent.youtube_text') }}</span>
            <a
                v-if="watchUrl"
                :href="watchUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex w-fit items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ t('ui.embed_consent.open_external') }}
                <ExternalLink :class="cn('size-4', mirrorClass)" aria-hidden="true" />
                <span class="sr-only">{{ t('app.new_tab') }}</span>
            </a>
        </figcaption>
    </figure>
</template>
