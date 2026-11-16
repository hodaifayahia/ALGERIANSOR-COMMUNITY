<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleCheck, Info, Undo2 } from '@lucide/vue';
import { computed, nextTick, useTemplateRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { mirrorClass } from '@/composables/useDirection';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';

/**
 * Signed withdrawal link of a partner application (Law 18-07 right, Phase 2 contract §7.5). A pending application
 * shows a confirmation form that posts to the same signed URL (`actionUrl`, query string included); approved,
 * rejected and withdrawn applications show an explanation. Approved applicants are sent to the privacy page of their
 * partner space, where they can export or delete their data.
 */
const props = defineProps<{
    state: 'pending' | 'approved' | 'rejected' | 'withdrawn';
    organizationName: string;
    actionUrl: string;
    rejectedRetentionDays: number;
    privacyUrl: string | null;
}>();

const { t } = useI18n();

const form = useForm({});

const errors = computed(() => form.errors as Record<string, string | undefined>);

const resultHeading = useTemplateRef<HTMLElement>('resultHeading');

function withdraw(): void {
    form.post(props.actionUrl, { preserveScroll: true });
}

/**
 * The confirmation form (and its focused button) is removed once the application leaves the pending state, so the
 * result heading takes focus and screen readers announce the outcome. A direct visit keeps the normal focus order.
 */
watch(
    () => props.state,
    (state) => {
        if (state !== 'pending') {
            void nextTick(() => resultHeading.value?.focus());
        }
    },
);
</script>

<template>
    <PublicLayout :title="t('partners.withdraw.title')">
        <div class="mx-auto flex max-w-2xl flex-col gap-6 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-2">
                <h1 class="text-3xl font-bold tracking-tight text-ink-900 dark:text-sand-50">
                    {{ t('partners.withdraw.title') }}
                </h1>
                <p class="text-ink-600 dark:text-ink-300">
                    {{ t('partners.withdraw.organization', { name: organizationName }) }}
                </p>
            </header>

            <Card class="flex flex-col gap-5">
                <template v-if="state === 'pending'">
                    <Alert v-if="errors.application" variant="error">{{ errors.application }}</Alert>

                    <div class="flex flex-col gap-2">
                        <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">
                            {{ t('partners.withdraw.pending.heading') }}
                        </h2>
                        <p class="leading-relaxed text-ink-700 dark:text-ink-200">
                            {{ t('partners.withdraw.pending.text') }}
                        </p>
                    </div>

                    <form class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end" @submit.prevent="withdraw">
                        <Button :href="routes.home" variant="outline">{{ t('partners.withdraw.pending.keep') }}</Button>
                        <Button type="submit" variant="danger" :loading="form.processing">
                            <Undo2 class="size-4" :class="mirrorClass" aria-hidden="true" />
                            {{ t('partners.withdraw.pending.confirm') }}
                        </Button>
                    </form>
                </template>

                <template v-else>
                    <div class="flex items-start gap-3">
                        <CircleCheck
                            v-if="state === 'withdrawn'"
                            class="mt-1 size-6 shrink-0 text-secondary-600 dark:text-secondary-400"
                            aria-hidden="true"
                        />
                        <Info
                            v-else
                            class="mt-1 size-6 shrink-0 text-primary-700 dark:text-primary-300"
                            aria-hidden="true"
                        />
                        <div class="flex flex-col gap-2">
                            <h2
                                ref="resultHeading"
                                tabindex="-1"
                                class="text-xl font-bold text-ink-900 outline-none dark:text-sand-50"
                            >
                                {{ t(`partners.withdraw.${state}.heading`) }}
                            </h2>
                            <p class="leading-relaxed text-ink-700 dark:text-ink-200">
                                {{
                                    state === 'rejected'
                                        ? t('partners.withdraw.rejected.text', { days: rejectedRetentionDays })
                                        : t(`partners.withdraw.${state}.text`)
                                }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <Button v-if="state === 'approved' && privacyUrl" :href="privacyUrl" external>
                            {{ t('partners.withdraw.approved.action') }}
                        </Button>
                        <Button :href="routes.home" variant="outline">
                            <ArrowLeft class="size-4" :class="mirrorClass" aria-hidden="true" />
                            {{ t('partners.withdraw.home') }}
                        </Button>
                    </div>
                </template>
            </Card>
        </div>
    </PublicLayout>
</template>
