<script setup lang="ts">
import { Check, ChevronDown, Globe } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import { useLocale } from '@/composables/useLocale';
import { cn } from '@/lib/utils';

/**
 * Language switcher. Plain links to `/locale/{code}`: the server stores the choice and reloads the page, so the root
 * view gets the new `lang` and `dir`.
 *
 * - `segmented` (default): ع / FR / EN side by side (menu panel, footer);
 * - `menu`: one compact button with the current language that opens the list (header).
 */
const props = withDefaults(
    defineProps<{
        class?: string;
        variant?: 'segmented' | 'menu';
    }>(),
    {
        class: undefined,
        variant: 'segmented',
    },
);

const { t } = useI18n();
const { locale, locales } = useLocale();

const listId = useId();
const open = ref(false);
const root = useTemplateRef<HTMLElement>('root');
const toggle = useTemplateRef<HTMLButtonElement>('toggle');

const current = computed(() => locales.value.find((option) => option.code === locale.value) ?? null);

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open.value) {
        const focusWasInside = root.value?.contains(document.activeElement) ?? false;

        open.value = false;

        if (focusWasInside) {
            toggle.value?.focus();
        }
    }
}

function onFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;

    if (next !== null && !(root.value?.contains(next) ?? false)) {
        open.value = false;
    }
}

function onDocumentClick(event: MouseEvent): void {
    if (open.value && !(root.value?.contains(event.target as Node) ?? false)) {
        open.value = false;
    }
}

onMounted(() => {
    if (props.variant === 'menu') {
        window.addEventListener('keydown', onKeydown);
        document.addEventListener('click', onDocumentClick);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
});
</script>

<template>
    <nav
        v-if="variant === 'menu'"
        ref="root"
        :aria-label="t('locale.label')"
        :class="cn('relative shrink-0', props.class)"
        @focusout="onFocusOut"
    >
        <button
            ref="toggle"
            type="button"
            :aria-controls="listId"
            :aria-expanded="open"
            class="inline-flex h-10 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ink-700 hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 dark:text-sand-200 dark:hover:bg-ink-800"
            @click="open = !open"
        >
            <Globe class="size-4" aria-hidden="true" />
            <span aria-hidden="true">{{ t(`locale.short.${locale}`) }}</span>
            <span class="sr-only">{{ t('locale.label') }}: {{ current?.native_name }}</span>
            <ChevronDown :class="cn('size-3.5 transition-transform', open ? 'rotate-180' : '')" aria-hidden="true" />
        </button>
        <ul
            v-show="open"
            :id="listId"
            class="absolute end-0 top-full z-50 mt-2 flex w-40 flex-col gap-0.5 rounded-card border border-sand-200 bg-white p-2 shadow-card dark:border-ink-700 dark:bg-ink-900"
        >
            <li v-for="option in locales" :key="option.code">
                <a
                    :href="option.url"
                    :lang="option.code"
                    :hreflang="option.code"
                    :dir="option.direction"
                    :aria-current="option.code === locale ? 'true' : undefined"
                    class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-medium text-ink-800 hover:bg-sand-100 aria-[current=true]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=true]:text-primary-200"
                >
                    {{ option.native_name }}
                    <Check v-if="option.code === locale" class="size-4" aria-hidden="true" />
                </a>
            </li>
        </ul>
    </nav>

    <nav v-else :aria-label="t('locale.label')" :class="cn('shrink-0', props.class)">
        <ul
            class="flex items-center gap-0.5 rounded-full border border-sand-200 bg-white/80 p-0.5 dark:border-ink-700 dark:bg-ink-900/80"
        >
            <li v-for="option in locales" :key="option.code">
                <a
                    :href="option.url"
                    :lang="option.code"
                    :hreflang="option.code"
                    :title="option.native_name"
                    :aria-current="option.code === locale ? 'true' : undefined"
                    class="inline-flex h-8 min-w-9 items-center justify-center rounded-full px-2 text-sm font-semibold text-ink-700 transition-colors hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 aria-[current=true]:bg-primary-600 aria-[current=true]:text-white dark:text-sand-200 dark:hover:bg-ink-800 dark:aria-[current=true]:bg-primary-600"
                >
                    <span aria-hidden="true">{{ t(`locale.short.${option.code}`) }}</span>
                    <span class="sr-only">{{ option.native_name }}</span>
                </a>
            </li>
        </ul>
    </nav>
</template>
