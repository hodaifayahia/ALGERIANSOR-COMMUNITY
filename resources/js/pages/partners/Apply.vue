<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    Briefcase,
    CircleCheck,
    ClipboardCheck,
    Ellipsis,
    HandHelping,
    Info,
    Lightbulb,
    MailCheck,
    Megaphone,
    Send,
} from '@lucide/vue';
import { type Component, computed, nextTick, onMounted, ref, useTemplateRef, watch } from 'vue';
import { I18nT, useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Field from '@/components/ui/Field.vue';
import FieldError from '@/components/ui/FieldError.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import Select from '@/components/ui/Select.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routes } from '@/lib/routes';
import { cn } from '@/lib/utils';
import type { SelectOption } from '@/types';

/**
 * "Become a partner" form (ADR-044, Phase 2 contract §7.5): organisation, contact person, intended contributions,
 * consent. Three states: closed (the `partners` module is off), the form, and the thank-you state shown once after a
 * submission. The `homepage` field is an accessible honeypot: off-screen (not display:none), hidden from assistive
 * technologies and out of the tab order; the server drops any submission that fills it.
 */
const props = defineProps<{
    applicationsOpen: boolean;
    submitted: boolean;
    organizationTypes: SelectOption[];
    interests: SelectOption[];
    consentVersion: string;
    rejectedRetentionDays: number;
    messageMaxLength: number;
}>();

const { t } = useI18n();

const form = useForm({
    organization_name: '',
    organization_type: null as string | null,
    website: '',
    city: '',
    contact_name: '',
    contact_name_ar: '',
    contact_role: '',
    contact_email: '',
    contact_phone: '',
    interests: [] as string[],
    message: '',
    privacy_consent: false,
    terms: false,
    homepage: '',
});

const formEl = useTemplateRef<HTMLFormElement>('formEl');
const thanksHeading = useTemplateRef<HTMLElement>('thanksHeading');
const attemptedSubmit = ref(false);

const errors = computed(() => form.errors as Record<string, string | undefined>);

/** The error of a field, or of one of its items (`interests.0`). */
function errorFor(field: string): string | undefined {
    return (
        errors.value[field] ??
        Object.entries(errors.value).find(([key, message]) => key.startsWith(`${field}.`) && message)?.[1]
    );
}

const interestIcons: Record<string, Component> = {
    host_volunteers: HandHelping,
    publish_opportunities: Briefcase,
    sponsor: Banknote,
    expertise: Lightbulb,
    media_coverage: Megaphone,
    other: Ellipsis,
};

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

function setInterest(value: string, checked: boolean): void {
    form.interests = checked
        ? [...form.interests.filter((interest) => interest !== value), value]
        : form.interests.filter((interest) => interest !== value);

    form.clearErrors('interests');
}

function submit(): void {
    attemptedSubmit.value = true;

    form.post(routes.partnerApply, {
        preserveScroll: 'errors',
        onError: () => {
            void focusFirstInvalid(formEl.value);
        },
        onSuccess: () => {
            attemptedSubmit.value = false;
            form.reset();
        },
    });
}

/** The thank-you state takes focus, so that screen readers announce it instead of staying on the removed form. */
function focusThanks(): void {
    void nextTick(() => thanksHeading.value?.focus());
}

watch(
    () => props.submitted,
    (submitted) => {
        if (submitted) {
            focusThanks();
        }
    },
);

onMounted(() => {
    if (props.submitted) {
        focusThanks();
    }
});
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
                <Card v-if="!applicationsOpen" class="flex flex-col gap-4">
                    <Alert variant="info" :title="t('partners.apply.closed.title')">
                        {{ t('partners.apply.closed.text') }}
                    </Alert>
                    <Button :href="routes.home" variant="outline" class="w-fit">{{
                        t('partners.apply.thanks.home')
                    }}</Button>
                </Card>

                <Card v-else-if="submitted" class="flex flex-col items-start gap-4">
                    <CircleCheck class="size-10 text-secondary-600 dark:text-secondary-400" aria-hidden="true" />
                    <h2
                        ref="thanksHeading"
                        tabindex="-1"
                        class="text-2xl font-bold text-ink-900 outline-none dark:text-sand-50"
                    >
                        {{ t('partners.apply.thanks.title') }}
                    </h2>
                    <p class="leading-relaxed text-ink-700 dark:text-ink-200">{{ t('partners.apply.thanks.text') }}</p>
                    <Button :href="routes.home" variant="outline">{{ t('partners.apply.thanks.home') }}</Button>
                </Card>

                <div v-else class="flex flex-col gap-6">
                    <Alert v-if="attemptedSubmit && form.hasErrors" variant="error">{{ t('app.error_summary') }}</Alert>

                    <Card>
                        <form ref="formEl" class="flex flex-col gap-8" novalidate @submit.prevent="submit">
                            <p class="text-sm text-ink-600 dark:text-ink-300">
                                {{ t('partners.apply.required_note') }}
                            </p>

                            <!-- Organisation -->
                            <fieldset class="flex flex-col gap-5">
                                <legend class="float-start mb-1 flex w-full flex-col gap-1">
                                    <span class="text-lg font-bold text-ink-900 dark:text-sand-50">
                                        {{ t('partners.apply.sections.organization.title') }}
                                    </span>
                                    <span class="text-sm text-ink-600 dark:text-ink-300">
                                        {{ t('partners.apply.sections.organization.description') }}
                                    </span>
                                </legend>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        class="sm:col-span-2"
                                        :label="t('partners.apply.fields.organization_name')"
                                        :hint="t('partners.apply.fields.organization_name_hint')"
                                        :error="errorFor('organization_name')"
                                        required
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.organization_name"
                                            name="organization_name"
                                            autocomplete="organization"
                                            maxlength="200"
                                            required
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.organization_type')"
                                        :error="errorFor('organization_type')"
                                        required
                                    >
                                        <Select
                                            :id="id"
                                            v-model="form.organization_type"
                                            name="organization_type"
                                            :options="organizationTypes"
                                            :placeholder="t('partners.apply.fields.organization_type_placeholder')"
                                            required
                                            :invalid="invalid"
                                            :described-by="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.city')"
                                        :error="errorFor('city')"
                                        optional
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.city"
                                            name="city"
                                            autocomplete="address-level2"
                                            maxlength="120"
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        class="sm:col-span-2"
                                        :label="t('partners.apply.fields.website')"
                                        :hint="t('partners.apply.fields.website_hint')"
                                        :error="errorFor('website')"
                                        optional
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.website"
                                            type="url"
                                            name="website"
                                            inputmode="url"
                                            autocomplete="url"
                                            dir="ltr"
                                            maxlength="255"
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>
                                </div>
                            </fieldset>

                            <!-- Contact person -->
                            <fieldset class="flex flex-col gap-5 border-t border-sand-200 pt-8 dark:border-ink-800">
                                <legend class="float-start mb-1 flex w-full flex-col gap-1">
                                    <span class="text-lg font-bold text-ink-900 dark:text-sand-50">
                                        {{ t('partners.apply.sections.contact.title') }}
                                    </span>
                                    <span class="text-sm text-ink-600 dark:text-ink-300">
                                        {{ t('partners.apply.sections.contact.description') }}
                                    </span>
                                </legend>

                                <div class="grid gap-5 sm:grid-cols-2">
                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.contact_name')"
                                        :error="errorFor('contact_name')"
                                        required
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.contact_name"
                                            name="contact_name"
                                            autocomplete="name"
                                            maxlength="150"
                                            required
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.contact_name_ar')"
                                        :hint="t('partners.apply.fields.contact_name_ar_hint')"
                                        :error="errorFor('contact_name_ar')"
                                        optional
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.contact_name_ar"
                                            name="contact_name_ar"
                                            dir="rtl"
                                            lang="ar"
                                            autocomplete="off"
                                            maxlength="150"
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.contact_role')"
                                        :error="errorFor('contact_role')"
                                        optional
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.contact_role"
                                            name="contact_role"
                                            autocomplete="organization-title"
                                            maxlength="120"
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        :label="t('partners.apply.fields.contact_phone')"
                                        :hint="t('partners.apply.fields.contact_phone_hint')"
                                        :error="errorFor('contact_phone')"
                                        optional
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.contact_phone"
                                            type="tel"
                                            name="contact_phone"
                                            inputmode="tel"
                                            autocomplete="tel"
                                            dir="ltr"
                                            maxlength="30"
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>

                                    <Field
                                        v-slot="{ id, describedBy, invalid }"
                                        class="sm:col-span-2"
                                        :label="t('partners.apply.fields.contact_email')"
                                        :hint="t('partners.apply.fields.contact_email_hint')"
                                        :error="errorFor('contact_email')"
                                        required
                                    >
                                        <Input
                                            :id="id"
                                            v-model="form.contact_email"
                                            type="email"
                                            name="contact_email"
                                            inputmode="email"
                                            autocomplete="email"
                                            dir="ltr"
                                            maxlength="255"
                                            required
                                            :invalid="invalid"
                                            :aria-describedby="describedBy"
                                        />
                                    </Field>
                                </div>
                            </fieldset>

                            <!-- Contribution -->
                            <fieldset
                                class="flex flex-col gap-4 border-t border-sand-200 pt-8 dark:border-ink-800"
                                :aria-describedby="errorFor('interests') ? 'interests-error' : undefined"
                            >
                                <legend class="float-start mb-1 flex w-full flex-col gap-1">
                                    <span class="text-lg font-bold text-ink-900 dark:text-sand-50">
                                        {{ t('partners.apply.sections.contribution.title') }}
                                    </span>
                                    <span class="text-sm text-ink-600 dark:text-ink-300">
                                        {{ t('partners.apply.sections.contribution.description') }}
                                    </span>
                                </legend>

                                <p id="interests-label" class="text-sm font-medium text-ink-900 dark:text-sand-100">
                                    {{ t('partners.apply.fields.interests') }}
                                    <span class="text-red-700 dark:text-red-400" aria-hidden="true">*</span>
                                    <span class="sr-only">({{ t('app.required') }})</span>
                                </p>

                                <ul class="grid gap-3 sm:grid-cols-2" aria-labelledby="interests-label">
                                    <li
                                        v-for="(interest, index) in interests"
                                        :key="interest.value"
                                        :class="
                                            cn(
                                                'flex items-center gap-3 rounded-control border ps-3 transition-colors',
                                                form.interests.includes(interest.value)
                                                    ? 'border-primary-600 bg-primary-50 dark:border-primary-400 dark:bg-primary-950'
                                                    : 'border-sand-300 bg-white hover:border-sand-400 dark:border-ink-700 dark:bg-ink-900 dark:hover:border-ink-600',
                                            )
                                        "
                                    >
                                        <Checkbox
                                            :id="`interest-${interest.value}`"
                                            :model-value="form.interests.includes(interest.value)"
                                            name="interests[]"
                                            :invalid="index === 0 && Boolean(errorFor('interests'))"
                                            :described-by="errorFor('interests') ? 'interests-error' : undefined"
                                            @update:model-value="
                                                (checked: boolean) => setInterest(interest.value, checked)
                                            "
                                        />
                                        <label
                                            :for="`interest-${interest.value}`"
                                            class="flex min-h-12 flex-1 cursor-pointer items-center gap-2.5 py-3 pe-3 text-sm font-medium text-ink-800 dark:text-sand-100"
                                        >
                                            <component
                                                :is="interestIcons[interest.value] ?? Ellipsis"
                                                class="size-5 shrink-0 text-primary-700 dark:text-primary-300"
                                                aria-hidden="true"
                                            />
                                            {{ interest.label }}
                                        </label>
                                    </li>
                                </ul>
                                <FieldError id="interests-error" :message="errorFor('interests')" />

                                <Field
                                    v-slot="{ id, describedBy, invalid }"
                                    :label="t('partners.apply.fields.message')"
                                    :hint="t('partners.apply.fields.message_hint')"
                                    :error="errorFor('message')"
                                    optional
                                >
                                    <textarea
                                        :id="id"
                                        v-model="form.message"
                                        name="message"
                                        rows="5"
                                        :maxlength="messageMaxLength"
                                        :aria-invalid="invalid || undefined"
                                        :aria-describedby="[describedBy, 'message-count'].filter(Boolean).join(' ')"
                                        class="block w-full min-w-0 rounded-control border border-sand-300 bg-white px-3.5 py-2.5 text-base text-ink-900 shadow-xs transition-colors placeholder:text-ink-500 hover:border-sand-400 focus-visible:border-primary-600 focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-primary-600/40 aria-invalid:border-red-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50 dark:hover:border-ink-600 dark:focus-visible:border-primary-400 dark:aria-invalid:border-red-400"
                                    />
                                    <p
                                        id="message-count"
                                        class="text-end text-xs text-ink-600 tabular-nums dark:text-ink-300"
                                    >
                                        {{
                                            t('partners.apply.fields.message_count', {
                                                count: form.message.length,
                                                max: messageMaxLength,
                                            })
                                        }}
                                    </p>
                                </Field>
                            </fieldset>

                            <!-- Consent -->
                            <section
                                class="flex flex-col gap-4 rounded-card border border-sand-200 bg-sand-50 p-4 dark:border-ink-700 dark:bg-ink-950"
                                aria-labelledby="consent-heading"
                            >
                                <div class="flex items-start gap-3">
                                    <Info
                                        class="mt-0.5 size-5 shrink-0 text-primary-700 dark:text-primary-300"
                                        aria-hidden="true"
                                    />
                                    <div class="flex flex-col gap-1">
                                        <h2
                                            id="consent-heading"
                                            class="text-sm font-semibold text-ink-900 dark:text-sand-50"
                                        >
                                            {{ t('partners.apply.sections.consent.title') }}
                                        </h2>
                                        <p class="text-sm leading-relaxed text-ink-700 dark:text-ink-200">
                                            {{ t('partners.apply.sections.consent.intro') }}
                                        </p>
                                        <p class="text-sm leading-relaxed text-ink-700 dark:text-ink-200">
                                            {{ t('partners.apply.consent.retention', { days: rejectedRetentionDays }) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <div class="flex items-start gap-3">
                                        <Checkbox
                                            id="privacy_consent"
                                            v-model="form.privacy_consent"
                                            name="privacy_consent"
                                            class="mt-0.5"
                                            :invalid="Boolean(errorFor('privacy_consent'))"
                                            :described-by="
                                                errorFor('privacy_consent') ? 'privacy_consent-error' : undefined
                                            "
                                        />
                                        <label for="privacy_consent" class="text-sm text-ink-800 dark:text-sand-100">
                                            <I18nT keypath="partners.apply.consent.privacy" tag="span" scope="global">
                                                <template #link>
                                                    <a
                                                        :href="routes.privacy"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                                        >{{ t('partners.apply.consent.privacy_link')
                                                        }}<span class="sr-only"> {{ t('app.new_tab') }}</span></a
                                                    >
                                                </template>
                                            </I18nT>
                                        </label>
                                    </div>
                                    <FieldError id="privacy_consent-error" :message="errorFor('privacy_consent')" />
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <div class="flex items-start gap-3">
                                        <Checkbox
                                            id="terms"
                                            v-model="form.terms"
                                            name="terms"
                                            class="mt-0.5"
                                            :invalid="Boolean(errorFor('terms'))"
                                            :described-by="errorFor('terms') ? 'terms-error' : undefined"
                                        />
                                        <label for="terms" class="text-sm text-ink-800 dark:text-sand-100">
                                            <I18nT keypath="partners.apply.consent.terms" tag="span" scope="global">
                                                <template #link>
                                                    <a
                                                        :href="routes.terms"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                                                        >{{ t('partners.apply.consent.terms_link')
                                                        }}<span class="sr-only"> {{ t('app.new_tab') }}</span></a
                                                    >
                                                </template>
                                            </I18nT>
                                        </label>
                                    </div>
                                    <FieldError id="terms-error" :message="errorFor('terms')" />
                                </div>
                            </section>

                            <!-- Honeypot: people never see or reach it; bots that fill it are dropped by the server. -->
                            <div class="sr-only" aria-hidden="true">
                                <label for="partner-homepage">{{ t('partners.apply.fields.honeypot') }}</label>
                                <input
                                    id="partner-homepage"
                                    v-model="form.homepage"
                                    type="text"
                                    name="homepage"
                                    tabindex="-1"
                                    autocomplete="off"
                                />
                            </div>

                            <div class="flex justify-end border-t border-sand-200 pt-5 dark:border-ink-800">
                                <Button type="submit" :loading="form.processing">
                                    <Send class="size-4 rtl:-scale-x-100" aria-hidden="true" />
                                    {{ t('partners.apply.submit') }}
                                </Button>
                            </div>
                        </form>
                    </Card>
                </div>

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
