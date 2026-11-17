<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type InstallGuideData } from '@/components/pages/types';
import PhoneMockup from '@/components/site/PhoneMockup.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `install_guide` (/app): the APK installation in numbered steps, each with its screenshot in a phone frame (site
 * images `install.<key>`, swappable from the admin panel). The first step links to the download once a release exists.
 */
const props = defineProps<SectionComponentProps<InstallGuideData>>();
const { t } = useI18n();

const data = computed(() => props.section.data);
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <ol class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            <li v-for="(step, index) in data.steps" :key="step.key" class="flex flex-col gap-4">
                <PhoneMockup v-if="step.image" :image="step.image" :label="step.title" />
                <div class="flex items-start gap-3">
                    <span
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary-600 font-bold text-white tabular-nums"
                        aria-hidden="true"
                    >
                        {{ index + 1 }}
                    </span>
                    <div class="flex flex-col gap-1">
                        <h3 v-bind="langAttrs(step.title_lang)" class="font-semibold text-ink-900 dark:text-sand-50">
                            <span class="sr-only">{{ t('pages.install.step', { number: index + 1 }) }}</span>
                            {{ step.title }}
                        </h3>
                        <p
                            v-if="step.text"
                            v-bind="langAttrs(step.text_lang)"
                            class="text-sm text-ink-700 dark:text-ink-200"
                        >
                            {{ step.text }}
                        </p>
                        <a
                            v-if="index === 0 && data.download_url"
                            :href="data.download_url"
                            class="text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            download
                        >
                            {{ t('pages.app.download_apk') }}
                        </a>
                    </div>
                </div>
            </li>
        </ol>
    </SectionShell>
</template>
