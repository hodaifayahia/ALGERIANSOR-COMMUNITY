<script setup lang="ts">
import { Check, ChevronsUpDown } from '@lucide/vue';
import {
    ComboboxAnchor,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxItemIndicator,
    ComboboxPortal,
    ComboboxRoot,
    ComboboxTrigger,
    ComboboxViewport,
} from 'reka-ui';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';
import type { SelectOption } from '@/types';

/**
 * Searchable single-choice list (Reka UI combobox), for long option lists.
 */
const props = defineProps<{
    options: SelectOption<string | number>[];
    id?: string;
    name?: string;
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
    describedBy?: string;
    class?: string;
}>();

const model = defineModel<string | number | null>({ default: null });

const { t } = useI18n();

function displayValue(value: unknown): string {
    return props.options.find((option) => option.value === value)?.label ?? '';
}
</script>

<template>
    <ComboboxRoot v-model="model" :name="name" :disabled="disabled" open-on-focus>
        <ComboboxAnchor
            :class="
                cn(
                    'relative flex h-11 w-full items-center rounded-control border border-sand-300 bg-white shadow-xs transition-colors',
                    'focus-within:border-primary-600 focus-within:outline-2 focus-within:outline-primary-600/40',
                    invalid ? 'border-red-600 dark:border-red-400' : '',
                    'dark:border-ink-700 dark:bg-ink-900',
                    props.class,
                )
            "
        >
            <ComboboxInput
                :id="id"
                :display-value="displayValue"
                :placeholder="placeholder ?? t('app.search_placeholder')"
                :aria-invalid="invalid || undefined"
                :aria-describedby="describedBy"
                class="h-full w-full min-w-0 rounded-control bg-transparent ps-3.5 pe-10 text-base text-ink-900 outline-none placeholder:text-ink-500 dark:text-sand-50 dark:placeholder:text-ink-400"
            />
            <ComboboxTrigger
                class="absolute inset-y-0 end-0 flex w-10 items-center justify-center text-ink-500 dark:text-ink-400"
            >
                <ChevronsUpDown class="size-4" aria-hidden="true" />
            </ComboboxTrigger>
        </ComboboxAnchor>

        <ComboboxPortal>
            <ComboboxContent
                position="popper"
                :side-offset="6"
                class="z-50 max-h-80 w-(--reka-combobox-trigger-width) min-w-40 overflow-hidden rounded-control border border-sand-200 bg-white text-ink-900 shadow-card dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50"
            >
                <ComboboxViewport class="p-1">
                    <ComboboxEmpty class="px-3 py-2 text-sm text-ink-600 dark:text-ink-300">
                        {{ t('app.no_results') }}
                    </ComboboxEmpty>
                    <ComboboxItem
                        v-for="option in options"
                        :key="option.value"
                        :value="option.value"
                        :text-value="option.label"
                        :disabled="option.disabled"
                        class="relative flex min-h-10 cursor-default items-center rounded-lg py-2 ps-9 pe-3 text-sm outline-none select-none data-[disabled]:opacity-50 data-[highlighted]:bg-primary-50 data-[highlighted]:text-primary-900 dark:data-[highlighted]:bg-primary-950 dark:data-[highlighted]:text-primary-50"
                    >
                        <ComboboxItemIndicator class="absolute start-2.5 inline-flex items-center">
                            <Check class="size-4" aria-hidden="true" />
                        </ComboboxItemIndicator>
                        <span>{{ option.label }}</span>
                    </ComboboxItem>
                </ComboboxViewport>
            </ComboboxContent>
        </ComboboxPortal>
    </ComboboxRoot>
</template>
