<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef } from 'vue';
import { cn } from '@/lib/utils';

/**
 * A header navigation group (WAI-ARIA disclosure navigation): a button that opens a short list of links. Closes on
 * Escape (focus goes back to the button when it was inside), when focus or a click leaves it, and on navigation.
 * The button is highlighted while one of its links is the current page.
 */
const props = defineProps<{
    label: string;
    items: { key: string; label: string; url: string }[];
    isCurrent: (url: string) => boolean;
}>();

const listId = useId();
const open = ref(false);
const root = useTemplateRef<HTMLLIElement>('root');
const toggle = useTemplateRef<HTMLButtonElement>('toggle');

const hasCurrent = computed(() => props.items.some((item) => props.isCurrent(item.url)));

function close(returnFocus = false): void {
    open.value = false;

    if (returnFocus) {
        toggle.value?.focus();
    }
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && open.value) {
        close(root.value?.contains(document.activeElement) ?? false);
    }
}

function onFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;

    if (next !== null && !(root.value?.contains(next) ?? false)) {
        close();
    }
}

function onDocumentClick(event: MouseEvent): void {
    if (open.value && !(root.value?.contains(event.target as Node) ?? false)) {
        close();
    }
}

let stopNavigateListener: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick);
    stopNavigateListener = router.on('navigate', () => close());
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
    stopNavigateListener?.();
});
</script>

<template>
    <li ref="root" class="relative" @focusout="onFocusOut">
        <button
            ref="toggle"
            type="button"
            :aria-controls="listId"
            :aria-expanded="open"
            :class="
                cn(
                    'inline-flex items-center gap-1 rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap text-ink-700 hover:bg-sand-100 hover:text-ink-900 dark:text-sand-200 dark:hover:bg-ink-800 dark:hover:text-sand-50',
                    hasCurrent ? 'bg-primary-50 text-primary-800 dark:bg-primary-950 dark:text-primary-200' : '',
                )
            "
            @click="open = !open"
        >
            {{ label }}
            <ChevronDown :class="cn('size-4 transition-transform', open ? 'rotate-180' : '')" aria-hidden="true" />
        </button>
        <ul
            v-show="open"
            :id="listId"
            class="absolute start-0 top-full z-50 mt-2 flex w-56 flex-col gap-0.5 rounded-card border border-sand-200 bg-white p-2 shadow-card dark:border-ink-700 dark:bg-ink-900"
        >
            <li v-for="item in items" :key="item.key">
                <Link
                    :href="item.url"
                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                    class="flex rounded-lg px-3 py-2 text-sm font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                    @click="close()"
                >
                    {{ item.label }}
                </Link>
            </li>
        </ul>
    </li>
</template>
