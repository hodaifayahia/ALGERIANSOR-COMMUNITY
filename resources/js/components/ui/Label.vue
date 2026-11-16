<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

const props = defineProps<{
    for?: string;
    required?: boolean;
    optional?: boolean;
    class?: string;
}>();

const { t } = useI18n();
</script>

<template>
    <label
        :for="props.for"
        :class="
            cn(
                'inline-flex flex-wrap items-baseline gap-x-1.5 text-sm font-medium text-ink-900 dark:text-sand-100',
                props.class,
            )
        "
    >
        <slot />
        <template v-if="required">
            <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span>
            <span class="sr-only">({{ t('app.required') }})</span>
        </template>
        <span v-else-if="optional" class="text-xs font-normal text-ink-600 dark:text-ink-300"
            >({{ t('app.optional') }})</span
        >
    </label>
</template>
