<script setup lang="ts">
import { computed } from 'vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import { illustratedAvatarFor } from '@/lib/avatars';
import type { ImageSource } from '@/types';

/**
 * A person's photo (published only with consent, re-encoded conversions) or, without one, an illustrated avatar picked
 * from their name (`seed`, else the initials), so the same person always gets the same picture.
 */
const props = withDefaults(
    defineProps<{
        photo: ImageSource | null;
        initials: string;
        alt: string;
        size?: 'md' | 'lg';
        seed?: string | null;
    }>(),
    { size: 'md', seed: null },
);

const illustration = computed(() => illustratedAvatarFor(props.seed || props.initials));
</script>

<template>
    <span
        :class="[
            'inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary-100 font-semibold text-primary-800 dark:bg-primary-900 dark:text-primary-100',
            size === 'lg' ? 'size-24 text-2xl' : 'size-12 text-base',
        ]"
    >
        <ResponsiveImage
            v-if="photo"
            :image="{ ...photo, alt }"
            :sizes="size === 'lg' ? '96px' : '48px'"
            img-class="size-full object-cover"
        />
        <img
            v-else
            :src="illustration"
            alt=""
            :width="size === 'lg' ? 96 : 48"
            :height="size === 'lg' ? 96 : 48"
            loading="lazy"
            decoding="async"
            class="size-full object-cover"
        />
    </span>
</template>
