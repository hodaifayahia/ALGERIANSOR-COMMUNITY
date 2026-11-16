<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Check, Clock, Hourglass, RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { useLocale } from '@/composables/useLocale';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const props = defineProps<{
    account: {
        status: string;
        status_label: string;
        member_type: string | null;
        member_type_label: string | null;
        submitted_at: string | null;
        email: string;
        email_verified: boolean;
    };
    supportEmail: string | null;
}>();

const { t } = useI18n();
const { formatDate } = useLocale();
const refreshing = ref(false);

const timeline = computed(
    () =>
        [
            { key: 'created', state: 'done' },
            { key: 'verified', state: props.account.email_verified ? 'done' : 'current' },
            { key: 'review', state: props.account.email_verified ? 'current' : 'upcoming' },
            { key: 'access', state: 'upcoming' },
        ] as const,
);

/** Reload the page: once approved, the server sends the member to their panel. */
function refresh(): void {
    router.reload({
        onStart: () => (refreshing.value = true),
        onFinish: () => (refreshing.value = false),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('account.pending.title')"
        :heading="t('account.pending.heading')"
        :description="
            account.member_type_label
                ? t('account.pending.description', { type: account.member_type_label })
                : t('account.pending.description_generic')
        "
    >
        <div class="flex flex-col gap-6">
            <Card class="flex flex-col gap-5">
                <h2 class="text-base font-semibold text-ink-900 dark:text-sand-50">
                    {{ t('account.pending.details') }}
                </h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <dt class="text-ink-600 dark:text-ink-300">{{ t('account.pending.status') }}</dt>
                        <dd>
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-accent-100 px-2.5 py-1 text-xs font-semibold text-accent-900 dark:bg-accent-950 dark:text-accent-100"
                            >
                                <Clock class="size-3.5" aria-hidden="true" />
                                {{ account.status_label }}
                            </span>
                        </dd>
                    </div>
                    <div v-if="account.submitted_at" class="flex flex-col gap-1">
                        <dt class="text-ink-600 dark:text-ink-300">{{ t('account.pending.submitted') }}</dt>
                        <dd class="font-medium text-ink-900 dark:text-sand-50">
                            <time :datetime="account.submitted_at">{{ formatDate(account.submitted_at) }}</time>
                        </dd>
                    </div>
                    <div class="flex flex-col gap-1 sm:col-span-2">
                        <dt class="text-ink-600 dark:text-ink-300">{{ t('account.pending.email') }}</dt>
                        <dd class="font-medium break-all text-ink-900 dark:text-sand-50" dir="ltr">
                            {{ account.email }}
                        </dd>
                    </div>
                </dl>
            </Card>

            <Card>
                <h2 class="mb-4 text-base font-semibold text-ink-900 dark:text-sand-50">
                    {{ t('account.pending.timeline') }}
                </h2>
                <ol class="flex flex-col gap-4">
                    <li v-for="step in timeline" :key="step.key" class="flex items-center gap-3">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-full"
                            :class="{
                                'bg-secondary-700 text-white': step.state === 'done',
                                'bg-accent-100 text-accent-900 ring-2 ring-accent-400 dark:bg-accent-950 dark:text-accent-100':
                                    step.state === 'current',
                                'bg-sand-100 text-ink-500 dark:bg-ink-800 dark:text-ink-400': step.state === 'upcoming',
                            }"
                            aria-hidden="true"
                        >
                            <Check v-if="step.state === 'done'" class="size-4" :stroke-width="3" />
                            <Hourglass v-else-if="step.state === 'current'" class="size-4" />
                            <span v-else class="size-2 rounded-full bg-current" />
                        </span>
                        <span class="text-sm text-ink-900 dark:text-sand-50">
                            {{ t(`account.pending.steps.${step.key}`) }}
                            <span class="text-ink-600 dark:text-ink-300">
                                · {{ t(`account.pending.step_${step.state}`) }}
                            </span>
                        </span>
                    </li>
                </ol>
                <p class="mt-5 text-sm leading-relaxed text-ink-700 dark:text-ink-200">
                    {{ t('account.pending.next') }}
                </p>
            </Card>

            <p class="text-sm text-ink-600 dark:text-ink-300">
                <I18nT v-if="supportEmail" keypath="account.pending.support" tag="span" scope="global">
                    <template #email>
                        <a
                            :href="`mailto:${supportEmail}`"
                            class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                            dir="ltr"
                            >{{ supportEmail }}</a
                        >
                    </template>
                </I18nT>
                <template v-else>{{ t('account.pending.support_generic') }}</template>
            </p>

            <div class="flex flex-col gap-3 sm:flex-row">
                <Button variant="primary" :loading="refreshing" @click="refresh">
                    <RefreshCw v-if="!refreshing" class="size-4" aria-hidden="true" />
                    {{ t('account.pending.refresh') }}
                </Button>
                <Button :href="routes.logout" method="post" variant="outline">{{ t('account.pending.logout') }}</Button>
            </div>
        </div>
    </AuthLayout>
</template>
