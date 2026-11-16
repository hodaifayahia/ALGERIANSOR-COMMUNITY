<script setup lang="ts">
import { Check, ChevronDown } from '@lucide/vue';
import {
    SelectContent,
    SelectIcon,
    SelectItem,
    SelectItemIndicator,
    SelectItemText,
    SelectPortal,
    SelectRoot,
    SelectTrigger,
    SelectValue,
    SelectViewport,
} from 'reka-ui';
import { cn } from '@/lib/utils';
import type { SelectOption } from '@/types';

/**
 * Single-choice select (Reka UI): keyboard navigation, typeahead and RTL from the ConfigProvider.
 */
const props = defineProps<{
    options: SelectOption<string | number>[];
    id?: string;
    name?: string;
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
    required?: boolean;
    describedBy?: string;
    class?: string;
}>();

const model = defineModel<string | number | null>({ default: null });
</script>

<template>
    <SelectRoot v-model="model" :name="name" :disabled="disabled" :required="required">
        <SelectTrigger
            :id="id"
            :aria-invalid="invalid || undefined"
            :aria-describedby="describedBy"
            :class="
                cn(
                    'flex h-11 w-full min-w-0 items-center justify-between gap-2 rounded-control border border-sand-300 bg-white px-3.5 text-start text-base text-ink-900 shadow-xs transition-colors',
                    'hover:border-sand-400 data-[placeholder]:text-ink-500',
                    'focus-visible:border-primary-600 focus-visible:outline-2 focus-visible:outline-primary-600/40',
                    'disabled:cursor-not-allowed disabled:bg-sand-100 disabled:opacity-70',
                    'aria-invalid:border-red-600',
                    'dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50 dark:disabled:bg-ink-800 dark:aria-invalid:border-red-400 dark:data-[placeholder]:text-ink-400',
                    props.class,
                )
            "
        >
            <SelectValue :placeholder="placeholder" class="truncate" />
            <SelectIcon as-child>
                <ChevronDown class="size-4 shrink-0 text-ink-500 dark:text-ink-400" aria-hidden="true" />
            </SelectIcon>
        </SelectTrigger>

        <SelectPortal>
            <SelectContent
                position="popper"
                :side-offset="6"
                class="z-50 max-h-80 w-(--reka-select-trigger-width) min-w-40 overflow-hidden rounded-control border border-sand-200 bg-white text-ink-900 shadow-card dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50"
            >
                <SelectViewport class="p-1">
                    <SelectItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :disabled="option.disabled"
                        class="relative flex min-h-10 cursor-default items-center rounded-lg py-2 ps-9 pe-3 text-sm outline-none select-none data-[disabled]:opacity-50 data-[highlighted]:bg-primary-50 data-[highlighted]:text-primary-900 dark:data-[highlighted]:bg-primary-950 dark:data-[highlighted]:text-primary-50"
                    >
                        <SelectItemIndicator class="absolute start-2.5 inline-flex items-center">
                            <Check class="size-4" aria-hidden="true" />
                        </SelectItemIndicator>
                        <SelectItemText>{{ option.label }}</SelectItemText>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
