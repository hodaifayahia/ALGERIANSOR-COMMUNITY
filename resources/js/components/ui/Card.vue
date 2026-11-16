<script setup lang="ts">
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        as?: string;
        padded?: boolean;
        class?: string;
    }>(),
    {
        as: 'div',
        padded: true,
    },
);
</script>

<template>
    <component
        :is="as"
        :class="
            cn(
                'rounded-card border border-sand-200 bg-white text-ink-900 shadow-card dark:border-ink-800 dark:bg-ink-900 dark:text-sand-50',
                padded ? 'p-5 sm:p-6' : '',
                props.class,
            )
        "
    >
        <slot />
    </component>
</template>
