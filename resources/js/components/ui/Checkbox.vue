<script setup lang="ts">
import { Check } from '@lucide/vue';
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import { cn } from '@/lib/utils';

/**
 * Checkbox (Reka UI). Pair it with a <label for> pointing at `id`.
 */
const props = defineProps<{
    id?: string;
    name?: string;
    invalid?: boolean;
    disabled?: boolean;
    describedBy?: string;
    class?: string;
}>();

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <CheckboxRoot
        :id="id"
        :name="name"
        :disabled="disabled"
        :model-value="model"
        :aria-invalid="invalid || undefined"
        :aria-describedby="describedBy"
        :class="
            cn(
                'peer inline-flex size-5 shrink-0 items-center justify-center rounded-md border border-sand-400 bg-white text-white shadow-xs transition-colors',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
                'data-[state=checked]:border-primary-600 data-[state=checked]:bg-primary-600',
                'disabled:cursor-not-allowed disabled:opacity-60 aria-invalid:border-red-600',
                'dark:border-ink-600 dark:bg-ink-900 dark:focus-visible:outline-primary-400 dark:aria-invalid:border-red-400',
                props.class,
            )
        "
        @update:model-value="(value) => (model = value === true)"
    >
        <CheckboxIndicator class="flex items-center justify-center">
            <Check class="size-3.5" :stroke-width="3" aria-hidden="true" />
        </CheckboxIndicator>
    </CheckboxRoot>
</template>
