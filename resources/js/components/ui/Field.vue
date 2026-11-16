<script setup lang="ts">
import { computed, useId } from 'vue';
import { cn } from '@/lib/utils';
import FieldError from './FieldError.vue';
import Label from './Label.vue';

/**
 * A labelled form field: label, control (default slot), hint and error, wired together with ids.
 * The slot receives `id`, `describedBy` and `invalid` for the control.
 */
const props = defineProps<{
    label: string;
    id?: string;
    hint?: string | null;
    error?: string | null;
    required?: boolean;
    optional?: boolean;
    class?: string;
}>();

const fallbackId = useId();
const controlId = computed(() => props.id ?? fallbackId);
const hintId = computed(() => `${controlId.value}-hint`);
const errorId = computed(() => `${controlId.value}-error`);

const describedBy = computed(
    () => [props.error ? errorId.value : null, props.hint ? hintId.value : null].filter(Boolean).join(' ') || undefined,
);
</script>

<template>
    <div :class="cn('flex flex-col gap-1.5', props.class)">
        <Label :for="controlId" :required="required" :optional="optional">{{ label }}</Label>
        <slot :id="controlId" :described-by="describedBy" :invalid="Boolean(error)" />
        <p v-if="hint" :id="hintId" class="text-sm text-ink-600 dark:text-ink-300">{{ hint }}</p>
        <FieldError :id="errorId" :message="error" />
    </div>
</template>
