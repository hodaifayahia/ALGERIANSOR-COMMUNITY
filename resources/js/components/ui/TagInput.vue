<script setup lang="ts">
import { Plus, X } from '@lucide/vue';
import { TagsInputInput, TagsInputItem, TagsInputItemDelete, TagsInputItemText, TagsInputRoot } from 'reka-ui';
import { computed, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import { cn } from '@/lib/utils';

/**
 * Free-text tags (Reka UI tags input), e.g. skills: Enter, comma, paste or leaving the field adds a tag.
 * Optional suggestions are offered as buttons below the field.
 */
const props = defineProps<{
    id?: string;
    max?: number;
    placeholder?: string;
    suggestions?: string[];
    suggestionsLabel?: string;
    addSuggestionLabel?: (suggestion: string) => string;
    invalid?: boolean;
    describedBy?: string;
    class?: string;
}>();

const model = defineModel<string[]>({ default: () => [] });

const { t } = useI18n();
const suggestionsId = useId();

const isFull = computed(() => props.max !== undefined && model.value.length >= props.max);

const remainingSuggestions = computed(() =>
    (props.suggestions ?? [])
        .filter((suggestion) => !model.value.some((tag) => tag.toLocaleLowerCase() === suggestion.toLocaleLowerCase()))
        .slice(0, 12),
);

function addSuggestion(suggestion: string): void {
    if (!isFull.value) {
        model.value = [...model.value, suggestion];
    }
}
</script>

<template>
    <div :class="cn('flex flex-col gap-3', props.class)">
        <TagsInputRoot
            v-model="model"
            :max="max"
            add-on-paste
            add-on-blur
            :class="
                cn(
                    'flex min-h-11 w-full flex-wrap items-center gap-2 rounded-control border border-sand-300 bg-white px-2 py-1.5 shadow-xs transition-colors',
                    'focus-within:border-primary-600 focus-within:outline-2 focus-within:outline-primary-600/40',
                    invalid ? 'border-red-600 dark:border-red-400' : '',
                    'dark:border-ink-700 dark:bg-ink-900',
                )
            "
        >
            <TagsInputItem
                v-for="tag in model"
                :key="tag"
                :value="tag"
                class="inline-flex max-w-full items-center gap-1 rounded-full bg-primary-50 py-1 ps-3 pe-1 text-sm text-primary-900 data-[state=active]:ring-2 data-[state=active]:ring-primary-500 dark:bg-primary-950 dark:text-primary-50"
            >
                <TagsInputItemText class="truncate" />
                <TagsInputItemDelete
                    class="inline-flex size-6 items-center justify-center rounded-full hover:bg-primary-100 focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:bg-primary-900"
                    :aria-label="t('app.remove', { item: tag })"
                >
                    <X class="size-3.5" aria-hidden="true" />
                </TagsInputItemDelete>
            </TagsInputItem>

            <TagsInputInput
                :id="id"
                :placeholder="isFull ? undefined : placeholder"
                :aria-describedby="describedBy"
                :aria-invalid="invalid || undefined"
                class="h-8 min-w-32 flex-1 bg-transparent px-1.5 text-base text-ink-900 outline-none placeholder:text-ink-500 dark:text-sand-50 dark:placeholder:text-ink-400"
            />
        </TagsInputRoot>

        <div v-if="remainingSuggestions.length > 0 && !isFull" class="flex flex-col gap-2">
            <p :id="suggestionsId" class="text-xs font-medium text-ink-600 dark:text-ink-300">{{ suggestionsLabel }}</p>
            <ul class="flex flex-wrap gap-2" :aria-labelledby="suggestionsId">
                <li v-for="suggestion in remainingSuggestions" :key="suggestion">
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-full border border-sand-300 bg-white px-3 py-1.5 text-sm text-ink-800 transition-colors hover:border-primary-400 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100 dark:hover:border-primary-600 dark:hover:bg-primary-950"
                        :aria-label="addSuggestionLabel ? addSuggestionLabel(suggestion) : undefined"
                        @click="addSuggestion(suggestion)"
                    >
                        <Plus class="size-3.5" aria-hidden="true" />
                        <span>{{ suggestion }}</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
