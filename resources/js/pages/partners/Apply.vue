<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ClipboardCheck, MailCheck, Send } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import PartnerApplicationForm from '@/components/partners/PartnerApplicationForm.vue';
import Card from '@/components/ui/Card.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';
import type { SelectOption } from '@/types';

/**
 * "Become a partner" page (ADR-044, Phase 2 contract §7.5): the shared form (components/partners, also embedded in
 * `/for-partners#apply`, Phase 3 contract §8.3) and the steps of the review.
 */
defineProps<{
    applicationsOpen: boolean;
    submitted: boolean;
    organizationTypes: SelectOption[];
    interests: SelectOption[];
    consentVersion: string;
    rejectedRetentionDays: number;
    messageMaxLength: number;
}>();

const { t } = useI18n();

const steps = computed(() =>
    (
        [
            ['send', Send],
            ['review', ClipboardCheck],
            ['decision', MailCheck],
        ] as const
    ).map(([key, icon]) => ({
        key,
        icon,
        title: t(`partners.apply.steps.${key}.title`),
        text: t(`partners.apply.steps.${key}.text`),
    })),
);
</script>

<template>
    <PublicLayout :title="t('partners.apply.title')">
        <div class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
            <header class="flex max-w-3xl flex-col gap-3">
                <span
                    class="w-fit rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-800 dark:bg-primary-950 dark:text-primary-200"
                >
                    {{ t('partners.apply.eyebrow') }}
                </span>
                <h1 class="text-3xl font-bold tracking-tight text-ink-900 sm:text-4xl dark:text-sand-50">
                    {{ t('partners.apply.heading') }}
                </h1>
                <p class="text-lg leading-relaxed text-ink-600 dark:text-ink-300">{{ t('partners.apply.intro') }}</p>
            </header>

            <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <PartnerApplicationForm
                    :applications-open="applicationsOpen"
                    :submitted="submitted"
                    :organization-types="organizationTypes"
                    :interests="interests"
                    :rejected-retention-days="rejectedRetentionDays"
                    :message-max-length="messageMaxLength"
                />

                <aside aria-labelledby="partner-steps-heading" class="lg:sticky lg:top-24">
                    <Card class="flex flex-col gap-5">
                        <h2 id="partner-steps-heading" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                            {{ t('partners.apply.steps.title') }}
                        </h2>
                        <ol class="flex flex-col gap-5">
                            <li v-for="step in steps" :key="step.key" class="flex items-start gap-3">
                                <span
                                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300"
                                >
                                    <component :is="step.icon" class="size-4" aria-hidden="true" />
                                </span>
                                <div class="flex flex-col gap-1">
                                    <p class="font-semibold text-ink-900 dark:text-sand-50">{{ step.title }}</p>
                                    <p class="text-sm leading-relaxed text-ink-600 dark:text-ink-300">
                                        {{ step.text }}
                                    </p>
                                </div>
                            </li>
                        </ol>
                        <Link
                            :href="routes.privacy"
                            class="w-fit text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                        >
                            {{ t('partners.apply.steps.privacy') }}
                        </Link>
                    </Card>
                </aside>
            </div>
        </div>
    </PublicLayout>
</template>
