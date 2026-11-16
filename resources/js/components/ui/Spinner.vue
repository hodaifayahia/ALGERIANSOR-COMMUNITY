<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = defineProps<{
    /** Announced to screen readers; omit when the surrounding control already says it is busy. */
    label?: string;
    class?: string;
}>();
</script>

<template>
    <span :class="cn('inline-flex items-center', props.class)" :role="label ? 'status' : undefined">
        <svg class="size-full animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4Z" />
        </svg>
        <span v-if="label" class="sr-only">{{ label }}</span>
    </span>
</template>
