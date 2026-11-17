<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ImageSource } from '@/types';

/**
 * A public image (contract §10.3): `<picture>` with the AVIF then the WebP srcset, and an `<img>` carrying the
 * intrinsic width and height (no layout shift), `decoding="async"` and lazy loading by default.
 *
 * With `preload` (the page's LCP image only, e.g. the hero poster) it emits through `<Head>` one
 * `<link rel="preload" as="image" fetchpriority="high">` typed for the format the `<picture>` picks first: AVIF
 * when an AVIF srcset exists, else WebP, else the plain source. Browsers skip a preload whose `type` they cannot
 * decode, so the image is never fetched twice. Without any source the component renders nothing.
 */
const props = withDefaults(
    defineProps<{
        image: ImageSource;
        sizes?: string;
        loading?: 'lazy' | 'eager';
        fetchpriority?: 'high' | 'auto' | 'low';
        imgClass?: string;
        preload?: boolean;
    }>(),
    {
        sizes: '100vw',
        loading: 'lazy',
        fetchpriority: 'auto',
        imgClass: undefined,
        preload: false,
    },
);

const hasSource = computed(() => Boolean(props.image.src || props.image.webp_srcset || props.image.avif_srcset));

/** The fallback `src`: the plain source, else the first candidate of a srcset. */
const fallbackSrc = computed(() => {
    if (props.image.src) {
        return props.image.src;
    }

    const srcset = props.image.webp_srcset ?? props.image.avif_srcset ?? '';

    return srcset.split(',')[0]?.trim().split(/\s+/)[0] || undefined;
});

const preloadLink = computed<{ type: string | undefined; srcset: string | undefined; href: string | undefined } | null>(
    () => {
        if (!props.preload || !hasSource.value) {
            return null;
        }

        if (props.image.avif_srcset) {
            return { type: 'image/avif', srcset: props.image.avif_srcset, href: undefined };
        }

        if (props.image.webp_srcset) {
            return { type: 'image/webp', srcset: props.image.webp_srcset, href: undefined };
        }

        return { type: undefined, srcset: undefined, href: fallbackSrc.value };
    },
);
</script>

<template>
    <picture v-if="hasSource">
        <Head v-if="preloadLink">
            <link
                v-if="preloadLink.srcset"
                head-key="preload-image"
                rel="preload"
                as="image"
                fetchpriority="high"
                :type="preloadLink.type"
                :imagesrcset="preloadLink.srcset"
                :imagesizes="sizes"
            />
            <link
                v-else
                head-key="preload-image"
                rel="preload"
                as="image"
                fetchpriority="high"
                :href="preloadLink.href"
            />
        </Head>
        <source v-if="image.avif_srcset" type="image/avif" :srcset="image.avif_srcset" :sizes="sizes" />
        <source v-if="image.webp_srcset" type="image/webp" :srcset="image.webp_srcset" :sizes="sizes" />
        <img
            :src="fallbackSrc"
            :alt="image.alt"
            :width="image.width ?? undefined"
            :height="image.height ?? undefined"
            :loading="loading"
            :fetchpriority="fetchpriority"
            decoding="async"
            :class="imgClass"
        />
    </picture>
</template>
