<script setup lang="ts">
import { computed } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import { openConsentSettings } from '@/components/consent/ConsentBanner.vue';
import LegalSection from '@/components/LegalSection.vue';
import SeoHead from '@/components/seo/SeoHead.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import { THEME_STORAGE_KEY } from '@/composables/useTheme';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate } from '@/lib/format';
import type { LegalPrivacyProps, SeoData } from '@/types';

/**
 * The cookies notice (contract §10.8): every client-side store of the public site — the session cookie, `XSRF-TOKEN`,
 * the theme preference (both keys useTheme writes), `asr_consent`, `asr_vid` and `asr_hv` (consented only) and the
 * language-suggestion dismissal — with its purpose, lifetime (from the session lifetime and the `privacy.retention`
 * values), party and whether consent is needed, plus the "Cookie settings" button.
 */
const props = defineProps<{
    contactEmail: string | null;
    sessionCookie: string;
    sessionLifetimeMinutes: number;
    seo: SeoData;
    privacy: LegalPrivacyProps;
}>();

/** localStorage key of the dismissed language suggestion (resources/js/layouts/PublicLayout.vue). */
const LANGUAGE_SUGGESTION_KEY = 'asr_language_suggestion_dismissed';

/** Legacy theme key that resources/js/composables/useTheme.ts still writes next to `THEME_STORAGE_KEY`. */
const LEGACY_THEME_STORAGE_KEY = 'theme';

type ConsentNeed = 'required' | 'not_required' | 'preference';

interface StoreRow {
    key: string;
    name: string;
    storage: 'cookie' | 'local';
    lifetime: string;
    consent: ConsentNeed;
}

const { t, locale } = useI18n();
const { site } = usePublicSite();

const updatedAt = computed(() => formatDate(props.privacy.updated_at, locale.value));
const days = (value: number): string => t('legal.cookies.lifetime_days', { days: value });

const rows = computed<StoreRow[]>(() => {
    const analytics = site.value?.analytics;
    const sessionLifetime = t('legal.cookies.lifetime_session', { minutes: props.sessionLifetimeMinutes });

    return [
        {
            key: 'session',
            name: props.sessionCookie,
            storage: 'cookie',
            lifetime: sessionLifetime,
            consent: 'not_required',
        },
        { key: 'xsrf', name: 'XSRF-TOKEN', storage: 'cookie', lifetime: sessionLifetime, consent: 'not_required' },
        {
            key: 'consent',
            name: analytics?.consent_cookie ?? 'asr_consent',
            storage: 'cookie',
            lifetime: days(props.privacy.retention.consent_cookie_days),
            consent: 'not_required',
        },
        {
            key: 'visitor',
            name: 'asr_vid',
            storage: 'cookie',
            lifetime: days(props.privacy.retention.visitor_cookie_days),
            consent: 'required',
        },
        {
            key: 'variant',
            name: 'asr_hv',
            storage: 'cookie',
            lifetime: days(props.privacy.retention.variant_cookie_days),
            consent: 'required',
        },
        {
            key: 'theme',
            name: `${THEME_STORAGE_KEY}, ${LEGACY_THEME_STORAGE_KEY}`,
            storage: 'local',
            lifetime: t('legal.cookies.lifetime_persistent'),
            consent: 'preference',
        },
        {
            key: 'language',
            name: LANGUAGE_SUGGESTION_KEY,
            storage: 'local',
            lifetime: t('legal.cookies.lifetime_persistent'),
            consent: 'preference',
        },
    ];
});

const consentLabel: Record<ConsentNeed, string> = {
    required: 'legal.cookies.consent_required',
    not_required: 'legal.cookies.consent_not_required',
    preference: 'legal.cookies.consent_preference',
};
</script>

<template>
    <PublicLayout :title="seo.title">
        <SeoHead :seo="seo" />
        <div class="mx-auto flex max-w-4xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <div v-if="updatedAt" class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span
                        class="rounded-full bg-sand-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                        data-updated-at
                    >
                        {{ t('legal.updated', { date: updatedAt }) }}
                    </span>
                </div>
                <h1 class="text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl dark:text-sand-50">
                    {{ seo.title }}
                </h1>
                <p class="text-lg leading-relaxed text-ink-600 dark:text-ink-300">{{ t('legal.cookies.intro') }}</p>
            </header>

            <Card class="flex flex-col gap-8">
                <div class="-mx-2 overflow-x-auto px-2">
                    <table class="w-full min-w-[40rem] border-collapse text-start text-sm">
                        <caption class="sr-only">
                            {{
                                t('legal.cookies.table_caption')
                            }}
                        </caption>
                        <thead>
                            <tr class="border-b border-sand-200 text-ink-600 dark:border-ink-700 dark:text-ink-300">
                                <th scope="col" class="py-2 pe-4 text-start font-semibold">
                                    {{ t('legal.cookies.columns.name') }}
                                </th>
                                <th scope="col" class="py-2 pe-4 text-start font-semibold">
                                    {{ t('legal.cookies.columns.purpose') }}
                                </th>
                                <th scope="col" class="py-2 pe-4 text-start font-semibold">
                                    {{ t('legal.cookies.columns.lifetime') }}
                                </th>
                                <th scope="col" class="py-2 pe-4 text-start font-semibold">
                                    {{ t('legal.cookies.columns.storage') }}
                                </th>
                                <th scope="col" class="py-2 pe-4 text-start font-semibold">
                                    {{ t('legal.cookies.columns.party') }}
                                </th>
                                <th scope="col" class="py-2 text-start font-semibold">
                                    {{ t('legal.cookies.columns.consent') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in rows"
                                :key="row.key"
                                class="border-b border-sand-100 align-top last:border-0 dark:border-ink-800"
                                :data-store="row.key"
                            >
                                <th scope="row" class="py-3 pe-4 text-start font-mono text-xs font-semibold" dir="ltr">
                                    {{ row.name }}
                                </th>
                                <td class="py-3 pe-4 text-ink-700 dark:text-ink-200">
                                    {{ t(`legal.cookies.items.${row.key}`) }}
                                </td>
                                <td class="py-3 pe-4 text-ink-700 dark:text-ink-200">{{ row.lifetime }}</td>
                                <td class="py-3 pe-4 text-ink-700 dark:text-ink-200">
                                    {{
                                        row.storage === 'cookie'
                                            ? t('legal.cookies.storage_cookie')
                                            : t('legal.cookies.storage_local')
                                    }}
                                </td>
                                <td class="py-3 pe-4 text-ink-700 dark:text-ink-200">
                                    {{ t('legal.cookies.party_first') }}
                                </td>
                                <td class="py-3 text-ink-700 dark:text-ink-200">{{ t(consentLabel[row.consent]) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <LegalSection id="cookies-embeds" :heading="t('legal.cookies.embeds_heading')">
                    <p>{{ t('legal.cookies.embeds_text') }}</p>
                </LegalSection>

                <LegalSection id="cookies-manage" :heading="t('legal.cookies.manage_heading')">
                    <p>{{ t('legal.cookies.manage_text') }}</p>
                    <div v-if="site?.analytics?.enabled">
                        <Button variant="outline" @click="openConsentSettings()">
                            {{ t('legal.cookies.manage_button') }}
                        </Button>
                    </div>
                </LegalSection>

                <LegalSection id="cookies-contact" :heading="t('legal.privacy.contact_heading')">
                    <I18nT v-if="contactEmail" keypath="legal.privacy.contact_text" tag="p" scope="global">
                        <template #email>
                            <a
                                :href="`mailto:${contactEmail}`"
                                class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                dir="ltr"
                                >{{ contactEmail }}</a
                            >
                        </template>
                    </I18nT>
                    <p v-else>{{ t('legal.privacy.contact_generic') }}</p>
                </LegalSection>
            </Card>
        </div>
    </PublicLayout>
</template>
