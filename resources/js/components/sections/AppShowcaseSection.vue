<script setup lang="ts">
import { BellRing, Download } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs } from '@/components/landing/attributes';
import LandingButton from '@/components/landing/LandingButton.vue';
import LandingLink from '@/components/landing/LandingLink.vue';
import IconBadge from '@/components/site/IconBadge.vue';
import PhoneMockup from '@/components/site/PhoneMockup.vue';
import ScrollCarousel from '@/components/site/ScrollCarousel.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { useLocale } from '@/composables/useLocale';
import { formatFileSize } from '@/lib/format';
import type { ImageSource, LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * The Android app showcase (contract §3.2 `app_showcase`): screens in phone mockups (an accessible carousel), the
 * advantages, then either the current release (APK download, QR code, version, size, date) or the "coming soon"
 * block that invites visitors to the newsletter.
 */
interface AppShowcaseData {
    status: 'available' | 'prerelease';
    screens: { key: string; label: string | null; image: ImageSource }[];
    advantages_heading: string | null;
    advantages: { key: string; icon: string; title: string; text: string | null; text_lang?: LocaleCode }[];
    release: {
        version: string;
        size_bytes: number | null;
        released_at: string | null;
        min_android: string;
        download_url: string;
        qr: string | null;
    } | null;
    play_store_url: string | null;
    install_href: string | null;
    prerelease: {
        badge: string | null;
        heading: string | null;
        text: string | null;
        cta: string | null;
        cta_href: string | null;
    } | null;
}

const props = defineProps<{
    section: PublicSection<AppShowcaseData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { locale, formatDate } = useLocale();

const data = computed(() => props.section.data);

const screens = computed(() =>
    data.value.screens.map((screen) => {
        const label = screen.label ?? t(`landing.hero.screens.${screen.key}`);

        return {
            ...screen,
            label,
            image: { ...screen.image, alt: screen.image.alt || t('landing.hero.mockup_alt', { screen: label }) },
        };
    }),
);
</script>

<template>
    <SectionShell :section="section">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,6fr)_minmax(0,6fr)] lg:items-start">
            <ScrollCarousel
                v-if="screens.length"
                :label="t('landing.app_showcase.screens_label')"
                :items="screens"
                slide-class="w-52"
            >
                <template #item="{ item }">
                    <div>
                        <PhoneMockup :image="item.image" :label="item.label" />
                        <p class="mt-3 text-center text-sm font-medium text-ink-600 dark:text-ink-300">
                            {{ item.label }}
                        </p>
                    </div>
                </template>
            </ScrollCarousel>

            <div class="flex flex-col gap-8">
                <div
                    v-if="data.release"
                    class="flex flex-col gap-5 rounded-xl border border-sand-200 bg-white p-6 sm:flex-row sm:items-center dark:border-ink-800 dark:bg-ink-900"
                >
                    <img
                        v-if="data.release.qr"
                        :src="data.release.qr"
                        :alt="t('landing.app_showcase.qr_caption')"
                        width="144"
                        height="144"
                        class="size-36 shrink-0 rounded-xl border border-sand-200 bg-white p-2 dark:border-ink-800"
                        loading="lazy"
                        decoding="async"
                    />
                    <div class="flex flex-col gap-3">
                        <LandingButton
                            :href="data.release.download_url"
                            download
                            placement="app_showcase"
                            event="cta_download_app"
                        >
                            <Download class="size-5" aria-hidden="true" />
                            {{ t('landing.app_showcase.download_apk') }}
                        </LandingButton>
                        <p v-if="data.release.qr" class="text-sm text-ink-600 dark:text-ink-300">
                            {{ t('landing.app_showcase.qr_caption') }}
                        </p>
                        <ul class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-ink-600 dark:text-ink-300">
                            <li>{{ t('landing.app_showcase.version', { version: data.release.version }) }}</li>
                            <li v-if="data.release.size_bytes">
                                {{
                                    t('landing.app_showcase.size', {
                                        size: formatFileSize(data.release.size_bytes, locale),
                                    })
                                }}
                            </li>
                            <li v-if="data.release.released_at">
                                {{
                                    t('landing.app_showcase.updated', {
                                        date: formatDate(data.release.released_at, { dateStyle: 'medium' }),
                                    })
                                }}
                            </li>
                            <li>
                                {{ t('landing.app_showcase.requires_android', { version: data.release.min_android }) }}
                            </li>
                        </ul>
                        <div class="flex flex-wrap gap-4 text-sm font-semibold">
                            <LandingLink
                                v-if="data.install_href"
                                :href="data.install_href"
                                :event="null"
                                class="text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ t('landing.app_showcase.install_guide') }}
                            </LandingLink>
                            <a
                                v-if="data.play_store_url"
                                :href="data.play_store_url"
                                rel="noopener"
                                class="text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ t('landing.app_showcase.google_play') }}
                            </a>
                            <span v-else class="text-ink-500 dark:text-ink-400">{{
                                t('landing.app_showcase.google_play_soon')
                            }}</span>
                        </div>
                    </div>
                </div>

                <div
                    v-else-if="data.prerelease"
                    class="flex flex-col gap-3 rounded-xl border border-sand-200 bg-white p-6 dark:border-ink-800 dark:bg-ink-900"
                >
                    <span
                        v-if="data.prerelease.badge"
                        class="w-fit rounded-full bg-sand-100 px-3 py-1 text-xs font-semibold text-ink-700 dark:bg-ink-800 dark:text-sand-200"
                    >
                        {{ data.prerelease.badge }}
                    </span>
                    <h3 v-if="data.prerelease.heading" class="text-xl font-bold text-ink-900 dark:text-sand-50">
                        {{ data.prerelease.heading }}
                    </h3>
                    <p v-if="data.prerelease.text" class="leading-relaxed text-ink-700 dark:text-ink-200">
                        {{ data.prerelease.text }}
                    </p>
                    <LandingButton
                        v-if="data.prerelease.cta && data.prerelease.cta_href"
                        :href="data.prerelease.cta_href"
                        placement="app_showcase"
                        event="cta_newsletter"
                        size="md"
                        class="w-fit"
                    >
                        <BellRing class="size-4" aria-hidden="true" />
                        {{ data.prerelease.cta }}
                    </LandingButton>
                </div>

                <div v-if="data.advantages.length" class="flex flex-col gap-4">
                    <h3 v-if="data.advantages_heading" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                        {{ data.advantages_heading }}
                    </h3>
                    <ul class="grid gap-4 sm:grid-cols-2">
                        <li v-for="advantage in data.advantages" :key="advantage.key" class="flex gap-3">
                            <IconBadge :name="advantage.icon" tone="neutral" class="shrink-0" />
                            <div class="flex flex-col gap-1">
                                <p class="font-semibold text-ink-900 dark:text-sand-50">{{ advantage.title }}</p>
                                <p
                                    v-if="advantage.text"
                                    v-bind="langAttrs(advantage.text_lang)"
                                    class="text-sm leading-relaxed text-ink-600 dark:text-ink-300"
                                >
                                    {{ advantage.text }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </SectionShell>
</template>
