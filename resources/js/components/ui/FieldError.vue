<script setup lang="ts">
import { CircleAlert } from '@lucide/vue';

/**
 * Validation message of one field. Reference its `id` from the control's aria-describedby.
 * It is not a live region, because a step with five errors would interrupt itself: after a failed submission, pages
 * call `focusFirstInvalid()` (./focus-first-invalid.ts), which moves focus to the first invalid control or, when focus
 * is already there, announces this message (found through `data-field-error`).
 */
defineProps<{
    id?: string;
    message?: string | null;
}>();
</script>

<template>
    <p v-if="message" :id="id" data-field-error class="flex items-start gap-1.5 text-sm text-red-700 dark:text-red-400">
        <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
        <span>{{ message }}</span>
    </p>
</template>
