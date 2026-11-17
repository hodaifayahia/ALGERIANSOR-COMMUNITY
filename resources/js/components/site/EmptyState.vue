<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { mirrorClass } from '@/composables/useDirection';
import { cn } from '@/lib/utils';
import IconBadge from './IconBadge.vue';

/**
 * Honest empty state of a section without data, with a next action (contract §3.4): subscribe, contact,
 * register… Site-relative actions are Inertia links; anchors (`#apply`) and absolute URLs are plain links.
 * The surface is solid (white, ink-900 in dark mode), so its text keeps AA contrast on every section tone, the
 * dark primary and ink tones included.
 */
const props = defineProps<{
    text: string;
    title?: string;
    icon?: string;
    action?: { label: string; href: string };
}>();

const isInertiaLink = computed(() => {
    const href = props.action?.href ?? '';

    return href.startsWith('/') && !href.startsWith('//');
});
</script>

<template>
    <div
        class="mx-auto flex max-w-2xl flex-col items-center gap-3 rounded-card border border-dashed border-sand-300 bg-white px-6 py-10 text-center dark:border-ink-700 dark:bg-ink-900"
    >
        <IconBadge v-if="icon" :name="icon" tone="neutral" />
        <p v-if="title" class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ title }}</p>
        <p class="max-w-prose text-ink-600 dark:text-ink-300">{{ text }}</p>
        <component
            :is="isInertiaLink ? Link : 'a'"
            v-if="action"
            :href="action.href"
            class="mt-1 inline-flex items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
        >
            {{ action.label }}
            <ArrowRight :class="cn('size-4', mirrorClass)" aria-hidden="true" />
        </component>
    </div>
</template>
