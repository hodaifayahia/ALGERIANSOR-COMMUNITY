<script setup lang="ts">
import { computed } from 'vue';
import { mirrorClass } from '@/composables/useDirection';
import { directionalIcons, isIconName, resolveIcon } from '@/lib/icons';
import { cn } from '@/lib/utils';

/**
 * A catalogue icon (contract §10.5) in a rounded badge; directional icons are mirrored in right-to-left pages.
 * Decorative: the text next to it carries the meaning. Colour pairs keep at least 3:1 contrast for the glyph in
 * light and dark modes (WCAG 1.4.11).
 */
const props = withDefaults(
    defineProps<{
        name: string;
        tone?: 'primary' | 'secondary' | 'accent' | 'neutral';
        size?: 'sm' | 'md' | 'lg';
    }>(),
    { tone: 'primary', size: 'md' },
);

const icon = computed(() => resolveIcon(props.name));
const mirrored = computed(() => isIconName(props.name) && directionalIcons.includes(props.name));

const toneClass = computed(
    () =>
        ({
            primary: 'bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300',
            secondary: 'bg-secondary-50 text-secondary-700 dark:bg-secondary-950 dark:text-secondary-300',
            accent: 'bg-accent-50 text-accent-800 dark:bg-accent-950 dark:text-accent-300',
            neutral: 'bg-sand-100 text-ink-700 dark:bg-ink-800 dark:text-sand-200',
        })[props.tone],
);

const sizeClass = computed(
    () =>
        ({
            sm: ['size-9 rounded-xl', 'size-4.5'],
            md: ['size-12 rounded-2xl', 'size-6'],
            lg: ['size-14 rounded-2xl', 'size-7'],
        })[props.size],
);
</script>

<template>
    <span
        :class="cn('inline-flex shrink-0 items-center justify-center', sizeClass[0], toneClass)"
        :data-tone="tone"
        aria-hidden="true"
    >
        <component :is="icon" :class="cn(sizeClass[1], mirrored ? mirrorClass : '')" />
    </span>
</template>
