<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { track, type TrackableEvent } from '@/lib/tracking';
import { ctaEvent, isInternalPath } from './attributes';

/**
 * A link of a narrative section: an Inertia `<Link>` for site paths, a plain `<a>` for anchors, downloads and
 * absolute URLs (external ones open in the same tab, with `rel="noopener"`). When it is a call to action, the
 * matching conversion event is sent on click (first-party, contract §7.1).
 */
const props = withDefaults(
    defineProps<{
        href: string;
        placement?: string;
        abVariant?: string;
        event?: TrackableEvent | null;
        download?: boolean;
    }>(),
    { download: false, event: undefined },
);

const resolvedEvent = computed(() => (props.event === undefined ? ctaEvent(props.href) : props.event));
const isInertia = computed(() => !props.download && isInternalPath(props.href));
const isExternal = computed(() => /^https?:\/\//i.test(props.href));

function onClick(): void {
    if (resolvedEvent.value && props.placement) {
        track(resolvedEvent.value, { placement: props.placement, variant: props.abVariant });
    }
}
</script>

<template>
    <Link v-if="isInertia" :href="href" @click="onClick">
        <slot />
    </Link>
    <a v-else :href="href" :rel="isExternal ? 'noopener' : undefined" @click="onClick">
        <slot />
    </a>
</template>
