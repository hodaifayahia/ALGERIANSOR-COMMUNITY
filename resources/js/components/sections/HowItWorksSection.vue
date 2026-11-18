<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs } from '@/components/landing/attributes';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import VideoFacade from '@/components/site/VideoFacade.vue';
import { useLocale } from '@/composables/useLocale';
import type { ImageSource, LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * "How it works" (contract §3.2 `how_it_works`): numbered steps in reading order and, on the home page, the
 * explainer video behind a click-to-load facade (nothing is requested from YouTube before the click, P3-G).
 */
interface HowItWorksData {
    steps: { key: string; icon: string; title: string; text: string | null; text_lang?: LocaleCode }[];
    video: { heading: string | null; url: string; poster: ImageSource } | null;
    video_pending: boolean;
}

const props = defineProps<{
    section: PublicSection<HowItWorksData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { formatNumber } = useLocale();

const data = computed(() => props.section.data);
const poster = computed<ImageSource | null>(() =>
    data.value.video
        ? {
              ...data.value.video.poster,
              alt: data.value.video.poster.alt || t('landing.how_it_works.video.thumbnail_alt'),
          }
        : null,
);
</script>

<template>
    <SectionShell :section="section" centered>
        <ol class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            <li
                v-for="(step, index) in data.steps"
                :key="step.key"
                class="relative flex flex-col gap-3 rounded-xl border border-sand-200 bg-white p-6 dark:border-ink-800 dark:bg-ink-900"
            >
                <div class="flex items-center justify-between gap-3">
                    <IconBadge :name="step.icon" tone="neutral" />
                    <span class="text-3xl font-bold text-sand-300 tabular-nums dark:text-ink-700" aria-hidden="true">
                        {{ formatNumber(index + 1) }}
                    </span>
                </div>
                <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ step.title }}</h3>
                <p
                    v-if="step.text"
                    v-bind="langAttrs(step.text_lang)"
                    class="leading-relaxed text-ink-600 dark:text-ink-300"
                >
                    {{ step.text }}
                </p>
            </li>
        </ol>

        <div v-if="data.video" class="mx-auto mt-12 flex max-w-4xl flex-col gap-4">
            <h3 v-if="data.video.heading" class="text-center text-xl font-bold text-ink-900 dark:text-sand-50">
                {{ data.video.heading }}
            </h3>
            <VideoFacade :url="data.video.url" :title="t('landing.how_it_works.video.play')" :poster="poster" />
        </div>
        <p v-else-if="data.video_pending" class="mt-10 text-center text-ink-500 dark:text-ink-400">
            {{ t('landing.how_it_works.video.unavailable') }}
        </p>
    </SectionShell>
</template>
