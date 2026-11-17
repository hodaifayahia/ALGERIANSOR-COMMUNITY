<script setup lang="ts">
import { Download, ExternalLink, ShieldCheck, Smartphone } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import CopyButton from '@/components/pages/CopyButton.vue';
import type { AppDownloadData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { usePublicSite } from '@/composables/usePublicSite';
import { formatDate, formatFileSize } from '@/lib/format';
import { track } from '@/lib/tracking';
import type { SectionComponentProps } from '@/types';

/**
 * `app_download` (/app): the APK download card. With a published release: version, size, date, minimum Android
 * version, the download button (first-party `cta_download_app` event), a QR code for scanning from a computer and the
 * SHA-256 fingerprint with its copy button. Before the first release: an honest "coming soon" card with a way to be
 * told of the launch. The Google Play badge links to the listing once its URL is set, else reads "Coming to Google Play".
 */
const props = defineProps<SectionComponentProps<AppDownloadData>>();
const { t, locale } = useI18n();
const { url } = usePublicSite();

const data = computed(() => props.section.data);
const release = computed(() => data.value.release);
const notifyUrl = computed(() => `${url('home')}#news-social`);

function onDownload(): void {
    track('cta_download_app', { placement: 'app_download' });
}
</script>

<template>
    <SectionShell :section="section" :heading-level="2">
        <div
            v-if="data.status === 'available' && release"
            class="grid gap-8 rounded-2xl border border-sand-200 bg-white p-6 shadow-soft sm:p-8 lg:grid-cols-3 dark:border-ink-700 dark:bg-ink-900"
        >
            <div class="flex flex-col gap-5 lg:col-span-2">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.version') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50" dir="ltr">{{ release.version }}</dd>
                    </div>
                    <div v-if="release.size_bytes" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.size') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">
                            {{ formatFileSize(release.size_bytes, locale) }}
                        </dd>
                    </div>
                    <div v-if="release.released_at" class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.updated') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">
                            <time :datetime="release.released_at">{{ formatDate(release.released_at, locale) }}</time>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-0.5">
                        <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.app.facts.android') }}</dt>
                        <dd class="font-semibold text-ink-900 dark:text-sand-50">
                            {{ t('pages.app.requires', { version: release.min_android }) }}
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center gap-3">
                    <a
                        :href="release.download_url"
                        class="inline-flex h-12 items-center gap-2 rounded-control bg-primary-600 px-6 text-base font-semibold text-white shadow-soft hover:bg-primary-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                        download
                        @click="onDownload"
                    >
                        <Download class="size-5" aria-hidden="true" />
                        {{ t('pages.app.download_apk') }}
                    </a>
                    <a
                        v-if="data.play_store_url"
                        :href="data.play_store_url"
                        rel="noopener"
                        target="_blank"
                        class="inline-flex h-12 items-center gap-2 rounded-control border border-sand-300 px-5 font-semibold text-ink-900 hover:bg-sand-100 dark:border-ink-700 dark:text-sand-50 dark:hover:bg-ink-800"
                    >
                        <ExternalLink class="size-4" :class="mirrorClass" aria-hidden="true" />
                        {{ t('pages.app.google_play') }}
                    </a>
                    <span
                        v-else
                        class="inline-flex h-12 items-center rounded-control border border-dashed border-sand-300 px-5 text-sm font-semibold text-ink-600 dark:border-ink-700 dark:text-ink-300"
                    >
                        {{ t('pages.app.google_play_soon') }}
                    </span>
                </div>

                <a
                    v-if="data.install_guide_anchor"
                    :href="`#${data.install_guide_anchor}`"
                    class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('pages.app.install_guide') }}
                </a>

                <div v-if="release.sha256" class="flex flex-col gap-2 rounded-xl bg-sand-50 p-4 dark:bg-ink-800">
                    <p class="flex items-center gap-2 font-semibold text-ink-900 dark:text-sand-50">
                        <ShieldCheck class="size-5 text-secondary-700 dark:text-secondary-300" aria-hidden="true" />
                        {{ t('pages.app.checksum_heading') }}
                    </p>
                    <p class="text-sm text-ink-700 dark:text-ink-200">{{ t('pages.app.checksum_text') }}</p>
                    <p class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.app.checksum_label') }}</p>
                    <code class="block text-xs break-all text-ink-900 dark:text-sand-50" dir="ltr">{{
                        release.sha256
                    }}</code>
                    <div>
                        <CopyButton
                            :text="release.sha256"
                            :label="t('pages.app.copy')"
                            :copied-label="t('pages.app.copied')"
                        />
                    </div>
                </div>
            </div>

            <figure v-if="data.qr_code" class="hidden flex-col items-center gap-3 text-center lg:flex">
                <img
                    :src="data.qr_code"
                    :alt="t('pages.app.qr_alt')"
                    width="200"
                    height="200"
                    class="rounded-xl bg-white p-2"
                />
                <figcaption class="text-sm text-ink-600 dark:text-ink-300">{{ t('pages.app.qr_caption') }}</figcaption>
            </figure>
        </div>

        <div
            v-else
            class="flex flex-col items-start gap-4 rounded-2xl border border-dashed border-sand-300 p-6 sm:p-8 dark:border-ink-700"
            data-app-status="prerelease"
        >
            <span
                class="inline-flex items-center gap-2 rounded-full bg-accent-50 px-3 py-1 text-sm font-semibold text-accent-900 dark:bg-accent-950 dark:text-accent-100"
            >
                <Smartphone class="size-4" aria-hidden="true" />
                {{ t('pages.app.prerelease.badge') }}
            </span>
            <p class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ t('pages.app.prerelease.heading') }}</p>
            <p class="max-w-2xl text-ink-700 dark:text-ink-200">{{ t('pages.app.prerelease.text') }}</p>
            <div class="flex flex-wrap gap-3">
                <a
                    :href="notifyUrl"
                    class="inline-flex h-11 items-center rounded-control bg-primary-600 px-5 font-semibold text-white hover:bg-primary-700"
                >
                    {{ t('pages.app.prerelease.cta') }}
                </a>
                <span
                    class="inline-flex h-11 items-center rounded-control border border-dashed border-sand-300 px-5 text-sm font-semibold text-ink-600 dark:border-ink-700 dark:text-ink-300"
                >
                    {{ t('pages.app.google_play_soon') }}
                </span>
            </div>
        </div>
    </SectionShell>
</template>
