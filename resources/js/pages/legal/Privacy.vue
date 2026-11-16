<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import LegalSection from '@/components/LegalSection.vue';
import Card from '@/components/ui/Card.vue';
import { mirrorClass } from '@/composables/useDirection';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';

/**
 * Summary of the privacy policy (Law 18-07), linked from the registration consent.
 */
defineProps<{
    consentVersion: string;
    purgeAfterDays: number;
    contactEmail: string | null;
}>();

const { t } = useI18n();
const page = usePage();
const isGuest = computed(() => page.props.auth.user === null);
</script>

<template>
    <PublicLayout :title="t('legal.privacy.title')">
        <div class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span
                        class="rounded-full bg-primary-50 px-2.5 py-1 text-primary-800 dark:bg-primary-950 dark:text-primary-200"
                    >
                        {{ t('legal.summary') }}
                    </span>
                    <span class="rounded-full bg-sand-100 px-2.5 py-1 text-ink-700 dark:bg-ink-800 dark:text-ink-200">
                        {{ t('legal.version', { version: consentVersion }) }}
                    </span>
                </div>
                <h1 class="text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl dark:text-sand-50">
                    {{ t('legal.privacy.title') }}
                </h1>
                <p class="text-lg leading-relaxed text-ink-600 dark:text-ink-300">{{ t('legal.privacy.intro') }}</p>
            </header>

            <Card class="flex flex-col gap-8">
                <LegalSection id="privacy-controller" :heading="t('legal.privacy.controller_heading')">
                    <p>{{ t('legal.privacy.controller_text') }}</p>
                </LegalSection>

                <LegalSection id="privacy-data" :heading="t('legal.privacy.data_heading')">
                    <ul class="flex list-disc flex-col gap-1.5 ps-5">
                        <li>{{ t('legal.privacy.data_identity') }}</li>
                        <li>{{ t('legal.privacy.data_academic') }}</li>
                        <li>{{ t('legal.privacy.data_optional') }}</li>
                        <li>{{ t('legal.privacy.data_activity') }}</li>
                    </ul>
                </LegalSection>

                <LegalSection id="privacy-purposes" :heading="t('legal.privacy.purposes_heading')">
                    <p>{{ t('legal.privacy.purposes_text') }}</p>
                </LegalSection>

                <LegalSection id="privacy-visibility" :heading="t('legal.privacy.visibility_heading')">
                    <p>{{ t('legal.privacy.visibility_text') }}</p>
                </LegalSection>

                <LegalSection id="privacy-retention" :heading="t('legal.privacy.retention_heading')">
                    <p>{{ t('legal.privacy.retention_text', { days: purgeAfterDays }) }}</p>
                </LegalSection>

                <LegalSection id="privacy-rights" :heading="t('legal.privacy.rights_heading')">
                    <p>{{ t('legal.privacy.rights_text') }}</p>
                </LegalSection>

                <LegalSection id="privacy-security" :heading="t('legal.privacy.security_heading')">
                    <p>{{ t('legal.privacy.security_text') }}</p>
                </LegalSection>

                <LegalSection id="privacy-contact" :heading="t('legal.privacy.contact_heading')">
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

            <Link
                v-if="isGuest"
                :href="routes.register"
                class="inline-flex w-fit items-center gap-1.5 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                <ArrowLeft class="size-4" :class="mirrorClass" aria-hidden="true" />
                {{ t('legal.back_to_register') }}
            </Link>
        </div>
    </PublicLayout>
</template>
