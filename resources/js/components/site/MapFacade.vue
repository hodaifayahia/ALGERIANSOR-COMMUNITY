<script setup lang="ts">
import { ExternalLink, MapPin } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { mirrorClass } from '@/composables/useDirection';
import { cn } from '@/lib/utils';
import ResponsiveImage from './ResponsiveImage.vue';
import type { ImageSource } from '@/types';

/**
 * Location without a third-party request (contract P3-G, §10.3): an admin-uploaded static map image (site image
 * `contact.map`) and a plain link that opens the map on openstreetmap.org in a new tab. No tiles, scripts or
 * iframes load from a map provider. Without an image, a neutral tile with the pin and the link is shown.
 */
defineProps<{
    image: ImageSource | null;
    url: string | null;
    label: string;
}>();

const { t } = useI18n();
</script>

<template>
    <figure class="flex flex-col gap-3">
        <div
            class="relative flex aspect-[16/10] items-center justify-center overflow-hidden rounded-card border border-sand-200 bg-sand-100 dark:border-ink-800 dark:bg-ink-900"
        >
            <ResponsiveImage
                v-if="image"
                :image="image"
                sizes="(min-width: 1024px) 50vw, 100vw"
                img-class="absolute inset-0 size-full object-cover"
            />
            <MapPin v-else class="size-12 text-primary-700 dark:text-primary-300" aria-hidden="true" />
        </div>
        <figcaption class="flex flex-col gap-1 text-sm">
            <span class="font-medium text-ink-900 dark:text-sand-50">{{ label }}</span>
            <a
                v-if="url"
                :href="url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex w-fit items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ t('ui.map_open') }}
                <ExternalLink :class="cn('size-4', mirrorClass)" aria-hidden="true" />
                <span class="sr-only">{{ t('app.new_tab') }}</span>
            </a>
        </figcaption>
    </figure>
</template>
