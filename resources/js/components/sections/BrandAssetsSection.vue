<script setup lang="ts">
import { Download } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type BrandAssetsData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `brand_assets` (/media-kit): the programme's logos to download (light and, when uploaded, dark backgrounds) with
 * the usage note. The University of Ghardaïa is shown for display only (its logo once uploaded, else its name).
 */
const props = defineProps<SectionComponentProps<BrandAssetsData>>();
const { t } = useI18n();

const data = computed(() => props.section.data);
</script>

<template>
    <SectionShell :section="section">
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            <figure
                v-for="logo in data.logos"
                :key="logo.key"
                class="flex flex-col gap-4 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
            >
                <div
                    class="flex h-40 items-center justify-center rounded-xl p-6"
                    :class="logo.key === 'dark' ? 'bg-ink-900' : 'bg-white'"
                >
                    <img
                        :src="logo.preview"
                        :alt="t(`pages.brand.logo_alt.${logo.key}`, { name: data.brand_name })"
                        :width="logo.width ?? undefined"
                        :height="logo.height ?? undefined"
                        loading="lazy"
                        decoding="async"
                        class="max-h-full w-auto object-contain"
                    />
                </div>
                <figcaption class="flex flex-col gap-3">
                    <span class="font-semibold text-ink-900 dark:text-sand-50">{{
                        t(`pages.brand.variants.${logo.key}`)
                    }}</span>
                    <span class="flex flex-wrap gap-2">
                        <a
                            v-for="download in logo.downloads"
                            :key="download.url"
                            :href="download.url"
                            download
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-sand-300 px-3 text-sm font-semibold text-ink-800 hover:bg-sand-100 dark:border-ink-700 dark:text-sand-100 dark:hover:bg-ink-800"
                        >
                            <Download class="size-4" aria-hidden="true" />
                            {{ t('pages.brand.download', { format: download.format.toUpperCase() }) }}
                        </a>
                    </span>
                </figcaption>
            </figure>

            <figure
                class="flex flex-col gap-4 rounded-2xl border border-dashed border-sand-300 p-6 dark:border-ink-700"
            >
                <div class="flex h-40 items-center justify-center rounded-xl bg-white p-6">
                    <img
                        v-if="data.university.logo"
                        :src="data.university.logo"
                        :alt="data.university.name"
                        loading="lazy"
                        decoding="async"
                        class="max-h-full w-auto object-contain"
                    />
                    <span v-else class="text-center text-lg font-semibold text-ink-900">{{
                        data.university.name
                    }}</span>
                </div>
                <figcaption class="flex flex-col gap-1">
                    <span class="font-semibold text-ink-900 dark:text-sand-50">{{ t('pages.brand.university') }}</span>
                    <span class="text-sm text-ink-600 dark:text-ink-300">{{ t('pages.brand.university_note') }}</span>
                </figcaption>
            </figure>
        </div>

        <p
            v-if="data.usage_note"
            v-bind="langAttrs(data.usage_note_lang)"
            class="mt-6 max-w-3xl rounded-xl bg-sand-50 p-4 text-ink-700 dark:bg-ink-800 dark:text-ink-200"
        >
            {{ data.usage_note }}
        </p>
    </SectionShell>
</template>
