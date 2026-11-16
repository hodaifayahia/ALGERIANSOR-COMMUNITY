<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import { cn } from '@/lib/utils';

/**
 * Inline message. Errors are announced immediately (role="alert"), other variants politely (role="status").
 */
const props = withDefaults(
    defineProps<{
        variant?: 'info' | 'success' | 'warning' | 'error';
        title?: string | null;
        class?: string;
    }>(),
    {
        variant: 'info',
        title: null,
    },
);

const icon = computed(
    () =>
        ({
            info: Info,
            success: CircleCheck,
            warning: TriangleAlert,
            error: CircleAlert,
        })[props.variant],
);

const tone = computed(
    () =>
        ({
            info: 'border-primary-200 bg-primary-50 text-primary-900 dark:border-primary-800 dark:bg-primary-950 dark:text-primary-50',
            success:
                'border-secondary-200 bg-secondary-50 text-secondary-900 dark:border-secondary-800 dark:bg-secondary-950 dark:text-secondary-50',
            warning:
                'border-accent-200 bg-accent-50 text-accent-900 dark:border-accent-800 dark:bg-accent-950 dark:text-accent-50',
            error: 'border-red-200 bg-red-50 text-red-900 dark:border-red-900 dark:bg-red-950 dark:text-red-50',
        })[props.variant],
);
</script>

<template>
    <div
        :role="variant === 'error' ? 'alert' : 'status'"
        :class="cn('flex gap-3 rounded-control border p-4 text-sm', tone, props.class)"
    >
        <component :is="icon" class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
        <div class="flex min-w-0 flex-col gap-1">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <div class="leading-relaxed"><slot /></div>
        </div>
    </div>
</template>
