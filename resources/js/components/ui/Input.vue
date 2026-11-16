<script setup lang="ts">
import { cn } from '@/lib/utils';

/**
 * Text input. Other attributes (id, type, name, autocomplete, aria-describedby…) go to the <input>.
 * 16px text prevents the zoom-on-focus of mobile Safari.
 */
const props = defineProps<{
    invalid?: boolean;
    class?: string;
}>();

const model = defineModel<string>({ default: '' });
</script>

<template>
    <input
        v-model="model"
        :aria-invalid="invalid || undefined"
        :class="
            cn(
                'block h-11 w-full min-w-0 rounded-control border border-sand-300 bg-white px-3.5 text-base text-ink-900 shadow-xs transition-colors',
                'placeholder:text-ink-500 hover:border-sand-400',
                'focus-visible:border-primary-600 focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-primary-600/40',
                'disabled:cursor-not-allowed disabled:bg-sand-100 disabled:opacity-70',
                'aria-invalid:border-red-600 aria-invalid:focus-visible:outline-red-600/40',
                'dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50 dark:placeholder:text-ink-400 dark:hover:border-ink-600',
                'dark:focus-visible:border-primary-400 dark:focus-visible:outline-primary-400/40 dark:disabled:bg-ink-800',
                'dark:aria-invalid:border-red-400',
                props.class,
            )
        "
    />
</template>
