<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { MailCheck } from '@lucide/vue';
import { computed } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const props = defineProps<{
    email: string | null;
    awaitingApproval: boolean;
    /**
     * Programme contact address (general settings). A member who registered with a wrong address asks the programme
     * team to correct it: registering again is refused when it reuses the student number this account holds.
     */
    supportEmail?: string | null;
}>();

const { t } = useI18n();
const page = usePage();

/** Fortify flashes the `verification-link-sent` code after resending the link. */
const linkSent = computed(() => page.props.flash.status === 'verification-link-sent');

const form = useForm({});

function resend(): void {
    form.post(routes.verificationSend, { preserveScroll: true });
}
</script>

<template>
    <AuthLayout :title="t('auth.verify.title')" :heading="t('auth.verify.heading')">
        <Card class="flex flex-col gap-5">
            <div class="flex items-start gap-4">
                <span
                    class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300"
                >
                    <MailCheck class="size-6" aria-hidden="true" />
                </span>
                <p class="text-base leading-relaxed text-ink-800 dark:text-sand-100">
                    {{
                        props.email
                            ? t('auth.verify.description', { email: props.email })
                            : t('auth.verify.description_generic')
                    }}
                </p>
            </div>

            <Alert v-if="props.awaitingApproval" variant="info">{{ t('auth.verify.approval_note') }}</Alert>
            <Alert v-if="linkSent" variant="success">{{ t('auth.verify.sent') }}</Alert>

            <div
                class="flex flex-col gap-2 rounded-control bg-sand-50 p-4 text-sm text-ink-700 dark:bg-ink-950 dark:text-ink-200"
            >
                <p class="font-semibold text-ink-900 dark:text-sand-50">{{ t('auth.verify.tips_heading') }}</p>
                <ul class="list-disc ps-5">
                    <li>{{ t('auth.verify.tip_spam') }}</li>
                    <li>{{ t('auth.verify.tip_wait') }}</li>
                </ul>
            </div>

            <form @submit.prevent="resend">
                <Button type="submit" block :loading="form.processing">{{ t('auth.verify.resend') }}</Button>
            </form>

            <div
                class="flex flex-col gap-3 border-t border-sand-200 pt-4 text-sm text-ink-600 dark:border-ink-800 dark:text-ink-300"
            >
                <p>
                    <I18nT v-if="props.supportEmail" keypath="auth.verify.wrong_email" tag="span" scope="global">
                        <template #email>
                            <a
                                :href="`mailto:${props.supportEmail}`"
                                class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                dir="ltr"
                                >{{ props.supportEmail }}</a
                            >
                        </template>
                    </I18nT>
                    <template v-else>{{ t('auth.verify.wrong_email_generic') }}</template>
                </p>
                <Button :href="routes.logout" method="post" variant="outline">{{ t('auth.verify.logout') }}</Button>
            </div>
        </Card>
    </AuthLayout>
</template>
