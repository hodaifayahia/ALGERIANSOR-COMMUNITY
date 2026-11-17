<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { AppReleasesData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import { formatDate, formatFileSize } from '@/lib/format';
import type { SectionComponentProps } from '@/types';

/**
 * `app_releases` (/app): the version history of published releases, newest first: date, size, minimum Android
 * version, SHA-256 and the changelog (SafeMarkdown output). Only the current release links to the download.
 */
const props = defineProps<SectionComponentProps<AppReleasesData>>();
const { t, locale } = useI18n();

const data = computed(() => props.section.data);
const releases = computed(() => data.value.releases ?? []);
</script>

<template>
    <SectionShell :section="section" width="narrow">
        <ol class="flex flex-col gap-6">
            <li
                v-for="release in releases"
                :key="release.version_code"
                class="flex flex-col gap-3 rounded-2xl border border-sand-200 p-6 dark:border-ink-700"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">
                        {{ t('pages.app.facts.version') }} <span dir="ltr">{{ release.version }}</span>
                    </h3>
                    <span
                        v-if="release.is_current"
                        class="rounded-full bg-secondary-50 px-3 py-1 text-sm font-semibold text-secondary-800 dark:bg-secondary-950 dark:text-secondary-200"
                    >
                        {{ t('pages.releases.current') }}
                    </span>
                </div>
                <dl class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
                    <div v-if="release.released_at" class="flex gap-1.5">
                        <dt class="text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.updated') }}</dt>
                        <dd class="font-semibold text-ink-800 dark:text-sand-100">
                            <time :datetime="release.released_at">{{ formatDate(release.released_at, locale) }}</time>
                        </dd>
                    </div>
                    <div v-if="release.size_bytes" class="flex gap-1.5">
                        <dt class="text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.size') }}</dt>
                        <dd class="font-semibold text-ink-800 dark:text-sand-100">
                            {{ formatFileSize(release.size_bytes, locale) }}
                        </dd>
                    </div>
                    <div class="flex gap-1.5">
                        <dt class="text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.android') }}</dt>
                        <dd class="font-semibold text-ink-800 dark:text-sand-100" dir="ltr">
                            {{ release.min_android }}+
                        </dd>
                    </div>
                </dl>
                <!-- changelog_html is SafeMarkdown output (raw HTML stripped, unsafe links removed; contract §3.1). -->
                <!-- eslint-disable vue/no-v-html -->
                <div
                    v-if="release.changelog_html"
                    class="flex flex-col gap-2 text-ink-700 dark:text-ink-200 [&_a]:font-semibold [&_a]:text-primary-700 [&_a]:underline dark:[&_a]:text-primary-300 [&_ol]:list-decimal [&_ol]:ps-6 [&_ul]:list-disc [&_ul]:ps-6"
                    v-html="release.changelog_html"
                />
                <!-- eslint-enable vue/no-v-html -->
                <details v-if="release.sha256" class="text-sm">
                    <summary class="cursor-pointer font-semibold text-ink-700 dark:text-ink-200">
                        {{ t('pages.app.checksum_label') }}
                    </summary>
                    <code class="mt-2 block break-all text-ink-900 dark:text-sand-50" dir="ltr">{{
                        release.sha256
                    }}</code>
                </details>
                <a
                    v-if="release.is_current && data.download_url"
                    :href="data.download_url"
                    class="self-start font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                    download
                >
                    {{ t('pages.app.download_apk') }}
                </a>
            </li>
        </ol>
    </SectionShell>
</template>
