<script setup lang="ts">
import { Download } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { PressPhotosData } from '@/components/pages/types';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `press_photos` (/media-kit): team photos cleared for press use, shown from their re-encoded conversions; the
 * download is a high-resolution JPEG without metadata (never the private original).
 */
const props = defineProps<SectionComponentProps<PressPhotosData>>();
const { t } = useI18n();

const photos = computed(() => props.section.data.photos ?? []);
</script>

<template>
    <SectionShell :section="section">
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="photo in photos" :key="photo.id" class="flex flex-col gap-3">
                <ResponsiveImage
                    :image="photo.image"
                    sizes="(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw"
                    img-class="aspect-[4/3] h-auto w-full rounded-2xl object-cover"
                />
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span v-if="photo.credit" class="text-sm text-ink-600 dark:text-ink-300">
                        {{ t('pages.photos.credit', { credit: photo.credit }) }}
                    </span>
                    <a
                        v-if="photo.download_url"
                        :href="photo.download_url"
                        download
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-sand-300 px-3 text-sm font-semibold text-ink-800 hover:bg-sand-100 dark:border-ink-700 dark:text-sand-100 dark:hover:bg-ink-800"
                    >
                        <Download class="size-4" aria-hidden="true" />
                        {{ t('pages.photos.download') }}
                        <span class="sr-only">{{ photo.image.alt }}</span>
                    </a>
                </div>
            </li>
        </ul>
    </SectionShell>
</template>
