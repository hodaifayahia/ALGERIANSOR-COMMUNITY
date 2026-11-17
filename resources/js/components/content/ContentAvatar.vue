<script setup lang="ts">
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import type { ImageSource } from '@/types';

/**
 * A person's photo (published only with consent, re-encoded conversions) or, without one, their initials.
 */
withDefaults(
    defineProps<{
        photo: ImageSource | null;
        initials: string;
        alt: string;
        size?: 'md' | 'lg';
    }>(),
    { size: 'md' },
);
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
        <span v-else aria-hidden="true">{{ initials }}</span>
    </span>
</template>
