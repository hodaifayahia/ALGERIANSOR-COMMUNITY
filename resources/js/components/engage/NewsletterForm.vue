<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { ChevronDown, Send } from '@lucide/vue';
import { computed, ref, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Field from '@/components/ui/Field.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import { track } from '@/lib/tracking';
import { cn } from '@/lib/utils';
import type { SelectOption, SharedApp } from '@/types';

/**
 * Newsletter sign-up (Phase 3 contract §8.2, Law 18-07): e-mail address, newsletter language, explicit consent
 * (never ticked in advance) with the details of the processing, and an accessible honeypot (`hp_field`). Posts to
 * `newsletter.subscribe`; the server always answers with the same neutral message (double opt-in e-mail sent or not),
 * shown here in place of the form. Hidden while the `newsletter` module is off.
 *
 * `source` is the placement recorded with the subscription (funnel); `pendingDays` the retention of unconfirmed
 * requests (`asr.privacy.newsletter_pending_days`), shown in the processing details when given.
 */
const props = withDefaults(
    defineProps<{
        source: string;
        compact?: boolean;
        pendingDays?: number | null;
    }>(),
    {
        compact: false,
        pendingDays: null,
    },
);

const NEWSLETTER_URL = '/newsletter';

const { t } = useI18n();
const page = usePage();
const { feature, url } = usePublicSite();

const id = useId();
const formEl = useTemplateRef<HTMLFormElement>('formEl');
const succeeded = ref(false);
const tracked = ref(false);

const app = computed<SharedApp>(() => page.props.app);

const languages = computed<SelectOption[]>(() =>
    app.value.locales.map((locale) => ({ value: locale.code, label: locale.native_name })),
);

const form = useForm({
    email: '',
    locale: app.value.locale as string | null,
    consent: false,
    source: props.source,
    hp_field: '',
});

const details = computed(() => {
    const keys = ['controller', 'data', 'purpose', 'retention', 'rights'] as const;

    return keys
        .filter((key) => key !== 'retention' || props.pendingDays !== null)
        .map((key) => ({
            key,
            text:
                key === 'retention'
                    ? t('engage.newsletter.consent_details.retention', { days: props.pendingDays ?? 0 })
                    : t(`engage.newsletter.consent_details.${key}`),
        }));
});

function submit(): void {
    if (!tracked.value) {
        tracked.value = true;
        track('cta_newsletter', { placement: props.source });
    }

    form.post(NEWSLETTER_URL, {
        preserveScroll: true,
        preserveState: true,
        onError: () => {
            void focusFirstInvalid(formEl.value);
        },
        onSuccess: () => {
            succeeded.value = true;
            form.reset();
        },
    });
}
</script>

<template>
    <div v-if="feature('newsletter')" class="flex flex-col gap-4">
        <Alert v-if="succeeded" variant="success">{{ t('engage.newsletter.success') }}</Alert>

        <form v-else ref="formEl" class="flex flex-col gap-4" novalidate @submit.prevent="submit">
            <div :class="cn('grid gap-4', compact ? 'sm:grid-cols-[minmax(0,1fr)_12rem]' : 'sm:grid-cols-2')">
                <Field
                    :id="`${id}-email`"
                    v-slot="{ id: controlId, describedBy, invalid }"
                    :label="t('engage.newsletter.email_label')"
                    :error="form.errors.email"
                    required
                >
                    <Input
                        :id="controlId"
                        v-model="form.email"
                        type="email"
                        name="email"
                        inputmode="email"
                        autocomplete="email"
                        dir="ltr"
                        maxlength="255"
                        required
                        :placeholder="t('engage.newsletter.email_placeholder')"
                        :invalid="invalid"
                        :aria-describedby="describedBy"
                    />
                </Field>

                <Field
                    :id="`${id}-locale`"
                    v-slot="{ id: controlId, describedBy, invalid }"
                    :label="t('engage.newsletter.language_label')"
                    :error="form.errors.locale"
                >
                    <Select
                        :id="controlId"
                        v-model="form.locale"
                        name="locale"
                        :options="languages"
                        :invalid="invalid"
                        :described-by="describedBy"
                    />
                </Field>
            </div>

            <div class="flex flex-col gap-1.5">
                <div class="flex items-start gap-3">
                    <Checkbox
                        :id="`${id}-consent`"
                        v-model="form.consent"
                        name="consent"
                        class="mt-0.5"
                        :invalid="Boolean(form.errors.consent)"
                        :described-by="form.errors.consent ? `${id}-consent-error` : undefined"
                    />
                    <label :for="`${id}-consent`" class="text-sm leading-relaxed text-ink-800 dark:text-sand-100">
                        {{ t('engage.newsletter.consent') }}
                    </label>
                </div>
                <FieldError :id="`${id}-consent-error`" :message="form.errors.consent" />
            </div>

            <details
                class="group rounded-control border border-sand-200 bg-sand-50 text-sm dark:border-ink-700 dark:bg-ink-950"
            >
                <summary
                    class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-2 px-3 py-2 font-medium text-ink-800 dark:text-sand-100 [&::-webkit-details-marker]:hidden"
                >
                    {{ t('engage.newsletter.consent_details_toggle') }}
                    <ChevronDown
                        class="size-4 shrink-0 transition-transform group-open:rotate-180"
                        aria-hidden="true"
                    />
                </summary>
                <ul class="flex flex-col gap-2 px-3 pb-3 leading-relaxed text-ink-700 dark:text-ink-200">
                    <li v-for="detail in details" :key="detail.key">{{ detail.text }}</li>
                    <li>
                        <a
                            :href="url('privacy')"
                            class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                        >
                            {{ t('engage.newsletter.privacy_link') }}
                        </a>
                    </li>
                </ul>
            </details>

            <!-- Honeypot: people never see or reach it; bots that fill it are dropped by the server. -->
            <div class="sr-only" aria-hidden="true">
                <label :for="`${id}-hp`">{{ t('engage.newsletter.honeypot') }}</label>
                <input
                    :id="`${id}-hp`"
                    v-model="form.hp_field"
                    type="text"
                    name="hp_field"
                    tabindex="-1"
                    autocomplete="off"
                />
            </div>

            <div>
                <Button type="submit" :loading="form.processing">
                    <Send class="size-4 rtl:-scale-x-100" aria-hidden="true" />
                    {{ form.processing ? t('engage.newsletter.submitting') : t('engage.newsletter.submit') }}
                </Button>
            </div>
        </form>
    </div>
</template>
