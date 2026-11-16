<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { buttonVariants, type ButtonVariants } from './button-variants';
import Spinner from './Spinner.vue';

/**
 * Button or link styled as a button.
 * - no `href`: a <button> (`loading` disables it and shows a spinner);
 * - `href`: an Inertia <Link> (`method` for POST links such as sign-out);
 * - `href` + `external`: a plain <a>, for pages that are not Inertia pages (the Filament panels).
 */
const props = withDefaults(
    defineProps<{
        variant?: ButtonVariants['variant'];
        size?: ButtonVariants['size'];
        block?: boolean;
        type?: 'button' | 'submit' | 'reset';
        href?: string;
        external?: boolean;
        method?: 'get' | 'post' | 'put' | 'patch' | 'delete';
        loading?: boolean;
        disabled?: boolean;
        class?: string;
    }>(),
    {
        variant: 'primary',
        size: 'md',
        block: false,
        type: 'button',
        external: false,
        loading: false,
        disabled: false,
    },
);

const classes = computed(() =>
    cn(buttonVariants({ variant: props.variant, size: props.size, block: props.block }), props.class),
);

const linkTag = computed(() => (props.method && props.method !== 'get' ? 'button' : 'a'));
</script>

<template>
    <Link
        v-if="href && !external"
        :href="href"
        :method="method"
        :as="linkTag"
        :class="classes"
        :aria-disabled="disabled || undefined"
    >
        <slot />
    </Link>
    <a v-else-if="href" :href="href" :class="classes" :aria-disabled="disabled || undefined">
        <slot />
    </a>
    <button v-else :type="type" :class="classes" :disabled="disabled || loading" :aria-busy="loading || undefined">
        <Spinner v-if="loading" class="size-4" />
        <slot />
    </button>
</template>
