<script setup lang="ts">
import { computed } from 'vue';
import { buttonVariants, type ButtonVariants } from '@/components/ui/button-variants';
import type { TrackableEvent } from '@/lib/tracking';
import { cn } from '@/lib/utils';
import LandingLink from './LandingLink.vue';

/**
 * A call to action styled as a button (the shared button styles) that tracks its conversion event.
 */
const props = withDefaults(
    defineProps<{
        href: string;
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        placement?: string;
        abVariant?: string;
        event?: TrackableEvent | null;
        download?: boolean;
        class?: string;
    }>(),
    { variant: 'primary', size: 'lg', event: undefined, download: false },
);

const classes = computed(() => cn(buttonVariants({ variant: props.variant, size: props.size }), props.class));
</script>

<template>
    <LandingLink
        :href="href"
        :placement="placement"
        :ab-variant="abVariant"
        :event="event"
        :download="download"
        :class="classes"
    >
        <slot />
    </LandingLink>
</template>
