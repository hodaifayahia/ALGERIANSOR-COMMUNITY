<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import LegalSection from '@/components/LegalSection.vue';
import SeoHead from '@/components/seo/SeoHead.vue';
import Card from '@/components/ui/Card.vue';
import { mirrorClass } from '@/composables/useDirection';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';
import type { LegalPrivacyProps, SeoData } from '@/types';

/**
 * Summary of the terms of use, linked from the registration consent. Phase 3: localized URLs and head metadata
 * (SeoHead, contract §5.2).
 */
defineProps<{
    consentVersion: string;
    contactEmail: string | null;
    seo: SeoData;
    privacy: LegalPrivacyProps;
}>();

const { t } = useI18n();
const page = usePage();
const isGuest = computed(() => page.props.auth.user === null);

const sections = ['purpose', 'account', 'conduct', 'content', 'moderation', 'changes'] as const;
</script>

<template>
    <PublicLayout :title="t('legal.terms.title')">
        <SeoHead :seo="seo" />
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
                    {{ t('legal.terms.title') }}
                </h1>
                <p class="text-lg leading-relaxed text-ink-600 dark:text-ink-300">{{ t('legal.terms.intro') }}</p>
            </header>

            <Card class="flex flex-col gap-8">
                <LegalSection
                    v-for="section in sections"
                    :id="`terms-${section}`"
                    :key="section"
                    :heading="t(`legal.terms.${section}_heading`)"
                >
                    <p>{{ t(`legal.terms.${section}_text`) }}</p>
                </LegalSection>

                <I18nT
                    v-if="contactEmail"
                    keypath="legal.terms.contact_text"
                    tag="p"
                    scope="global"
                    class="leading-relaxed text-ink-700 dark:text-ink-200"
                >
                    <template #email>
                        <a
                            :href="`mailto:${contactEmail}`"
                            class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                            dir="ltr"
                            >{{ contactEmail }}</a
                        >
                    </template>
                </I18nT>
                <p v-else class="leading-relaxed text-ink-700 dark:text-ink-200">
                    {{ t('legal.terms.contact_generic') }}
                </p>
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
