<script setup lang="ts">
import { Check, Copy } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';

/**
 * Copies a text to the clipboard (official descriptions, checksums, colour codes). The result is announced politely
 * to screen readers; without clipboard access the button does nothing visible and the text stays selectable.
 */
const props = defineProps<{
    text: string;
    label: string;
    copiedLabel: string;
}>();

const copied = ref(false);
let timer: ReturnType<typeof setTimeout> | undefined;

async function copy(): Promise<void> {
    try {
        await navigator.clipboard.writeText(props.text);
        copied.value = true;
        clearTimeout(timer);
        timer = setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        copied.value = false;
    }
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <span class="inline-flex">
        <button
            type="button"
            class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-sand-300 bg-white px-3 text-sm font-semibold text-ink-800 hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800"
            @click="copy"
        >
            <Check v-if="copied" class="size-4 text-secondary-700 dark:text-secondary-300" aria-hidden="true" />
            <Copy v-else class="size-4" aria-hidden="true" />
            <span>{{ copied ? copiedLabel : label }}</span>
        </button>
        <span class="sr-only" role="status" aria-live="polite">{{ copied ? copiedLabel : '' }}</span>
    </span>
</template>
