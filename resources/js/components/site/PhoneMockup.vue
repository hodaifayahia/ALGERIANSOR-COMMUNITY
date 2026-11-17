<script setup lang="ts">
import ResponsiveImage from './ResponsiveImage.vue';
import type { ImageSource } from '@/types';

/**
 * An app screen inside a CSS phone frame (contract §10.3): rounded body, speaker notch and a fixed 9:19.5 screen,
 * so the frame keeps its size before the screenshot loads (no layout shift). The width follows the parent (set
 * it with a class on the component, default 14 rem).
 */
withDefaults(
    defineProps<{
        image: ImageSource;
        label?: string;
        sizes?: string;
    }>(),
    {
        label: undefined,
        sizes: '(min-width: 640px) 240px, 60vw',
    },
);
</script>

<template>
    <figure class="mx-auto w-56 max-w-full">
        <div
            class="relative rounded-[2.5rem] border-[0.6rem] border-ink-900 bg-ink-900 shadow-card ring-1 ring-ink-950/20 dark:border-ink-700 dark:bg-ink-700 dark:ring-white/10"
        >
            <span
                class="absolute inset-x-0 top-1.5 z-10 mx-auto h-4 w-1/3 rounded-full bg-ink-900 dark:bg-ink-700"
                aria-hidden="true"
            />
            <div class="aspect-[9/19.5] overflow-hidden rounded-[1.9rem] bg-sand-100 dark:bg-ink-900">
                <ResponsiveImage :image="image" :sizes="sizes" img-class="size-full object-cover object-top" />
            </div>
        </div>
        <figcaption v-if="label" class="sr-only">{{ label }}</figcaption>
    </figure>
</template>
