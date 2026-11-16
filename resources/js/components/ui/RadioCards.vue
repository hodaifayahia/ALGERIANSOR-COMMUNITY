<script setup lang="ts">
import { CircleCheck } from '@lucide/vue';
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';
import type { Component } from 'vue';
import { cn } from '@/lib/utils';

export interface RadioCardOption {
    value: string;
    label: string;
    description?: string | null;
    icon?: Component;
}

/**
 * Radio group rendered as selectable cards (Reka UI): arrow keys move between cards (mirrored in RTL).
 */
const props = defineProps<{
    options: RadioCardOption[];
    name?: string;
    /** Accessible name of the group, usually the visible question. */
    label: string;
    labelledBy?: string;
    describedBy?: string;
    invalid?: boolean;
    class?: string;
}>();

const model = defineModel<string | null>({ default: null });
</script>

<template>
    <RadioGroupRoot
        :model-value="model ?? undefined"
        :name="name"
        :aria-label="labelledBy ? undefined : label"
        :aria-labelledby="labelledBy"
        :aria-describedby="describedBy"
        :aria-invalid="invalid || undefined"
        :class="cn('grid gap-3 sm:grid-cols-3', props.class)"
        @update:model-value="(value) => (model = typeof value === 'string' ? value : null)"
    >
        <RadioGroupItem
            v-for="option in options"
            :key="option.value"
            :value="option.value"
            :class="
                cn(
                    'group relative flex h-full flex-col items-start gap-2 rounded-card border-2 border-sand-200 bg-white p-4 text-start transition-colors',
                    'hover:border-primary-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
                    'data-[state=checked]:border-primary-600 data-[state=checked]:bg-primary-50',
                    'dark:border-ink-700 dark:bg-ink-900 dark:hover:border-primary-700 dark:focus-visible:outline-primary-400',
                    'dark:data-[state=checked]:border-primary-400 dark:data-[state=checked]:bg-primary-950',
                    invalid ? 'border-red-300 dark:border-red-800' : '',
                )
            "
        >
            <span class="flex w-full items-center justify-between gap-2">
                <span
                    class="flex size-10 items-center justify-center rounded-xl bg-sand-100 text-primary-700 group-data-[state=checked]:bg-primary-600 group-data-[state=checked]:text-white dark:bg-ink-800 dark:text-primary-300"
                >
                    <component :is="option.icon" v-if="option.icon" class="size-5" aria-hidden="true" />
                </span>
                <CircleCheck
                    class="size-5 text-primary-600 opacity-0 transition-opacity group-data-[state=checked]:opacity-100 dark:text-primary-400"
                    aria-hidden="true"
                />
            </span>
            <span class="text-base font-semibold text-ink-900 dark:text-sand-50">{{ option.label }}</span>
            <span v-if="option.description" class="text-sm text-ink-600 dark:text-ink-300">{{
                option.description
            }}</span>
        </RadioGroupItem>
    </RadioGroupRoot>
</template>
