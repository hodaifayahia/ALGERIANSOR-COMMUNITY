<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Send } from '@lucide/vue';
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
import type { SelectOption } from '@/types';

/**
 * The public contact form (Phase 3 contract §8.1): name, e-mail, optional mobile number and organisation, topic,
 * subject, message, explicit consent (never ticked in advance) and an accessible honeypot (`hp_field`, off-screen,
 * out of the tab order, `autocomplete="off"`). Posts to `contact.store`; the confirmation replaces the form.
 */
const props = defineProps<{
    categories: string[];
    messageMin: number;
    messageMax: number;
}>();

const CONTACT_URL = '/contact';

const { t } = useI18n();
const { url } = usePublicSite();

const id = useId();
const formEl = useTemplateRef<HTMLFormElement>('formEl');
const attemptedSubmit = ref(false);
const succeeded = ref(false);

const categoryOptions = computed<SelectOption[]>(() =>
    props.categories.map((value) => ({ value, label: t(`engage.contact.categories.${value}`) })),
);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    organization: '',
    category: null as string | null,
    subject: '',
    message: '',
    consent: false,
    hp_field: '',
});

function submit(): void {
    attemptedSubmit.value = true;

    form.post(CONTACT_URL, {
        preserveScroll: true,
        preserveState: true,
        onError: () => {
            void focusFirstInvalid(formEl.value);
        },
        onSuccess: () => {
            attemptedSubmit.value = false;
            succeeded.value = true;
            form.reset();
        },
    });
}
</script>

<template>
    <div class="flex flex-col gap-6">
        <Alert v-if="succeeded" variant="success">{{ t('engage.contact.success') }}</Alert>

        <template v-else>
            <Alert v-if="attemptedSubmit && form.hasErrors" variant="error">{{ t('app.error_summary') }}</Alert>

            <form ref="formEl" class="flex flex-col gap-6" novalidate @submit.prevent="submit">
                <p class="text-sm text-ink-600 dark:text-ink-300">{{ t('engage.contact.required_note') }}</p>

                <div class="grid gap-5 sm:grid-cols-2">
                    <Field
                        :id="`${id}-name`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.name')"
                        :error="form.errors.name"
                        required
                    >
                        <Input
                            :id="controlId"
                            v-model="form.name"
                            name="name"
                            autocomplete="name"
                            maxlength="150"
                            required
                            :invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-email`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.email')"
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
                            :invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-phone`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.phone')"
                        :hint="t('engage.contact.fields.phone_hint')"
                        :error="form.errors.phone"
                        optional
                    >
                        <Input
                            :id="controlId"
                            v-model="form.phone"
                            type="tel"
                            name="phone"
                            inputmode="tel"
                            autocomplete="tel"
                            dir="ltr"
                            maxlength="30"
                            :invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-organization`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.organization')"
                        :error="form.errors.organization"
                        optional
                    >
                        <Input
                            :id="controlId"
                            v-model="form.organization"
                            name="organization"
                            autocomplete="organization"
                            maxlength="150"
                            :invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-category`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.category')"
                        :error="form.errors.category"
                        required
                    >
                        <Select
                            :id="controlId"
                            v-model="form.category"
                            name="category"
                            :options="categoryOptions"
                            :placeholder="t('engage.contact.fields.category_placeholder')"
                            required
                            :invalid="invalid"
                            :described-by="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-subject`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        :label="t('engage.contact.fields.subject')"
                        :error="form.errors.subject"
                        required
                    >
                        <Input
                            :id="controlId"
                            v-model="form.subject"
                            name="subject"
                            maxlength="200"
                            required
                            :invalid="invalid"
                            :aria-describedby="describedBy"
                        />
                    </Field>

                    <Field
                        :id="`${id}-message`"
                        v-slot="{ id: controlId, describedBy, invalid }"
                        class="sm:col-span-2"
                        :label="t('engage.contact.fields.message')"
                        :error="form.errors.message"
                        required
                    >
                        <textarea
                            :id="controlId"
                            v-model="form.message"
                            name="message"
                            rows="6"
                            :minlength="messageMin"
                            :maxlength="messageMax"
                            required
                            :aria-invalid="invalid || undefined"
                            :aria-describedby="[describedBy, `${id}-message-count`].filter(Boolean).join(' ')"
                            class="block w-full min-w-0 rounded-control border border-sand-300 bg-white px-3.5 py-2.5 text-base text-ink-900 shadow-xs transition-colors placeholder:text-ink-500 hover:border-sand-400 focus-visible:border-primary-600 focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-primary-600/40 aria-invalid:border-red-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50 dark:hover:border-ink-600 dark:focus-visible:border-primary-400 dark:aria-invalid:border-red-400"
                        />
                        <p
                            :id="`${id}-message-count`"
                            class="text-end text-xs text-ink-600 tabular-nums dark:text-ink-300"
                        >
                            {{
                                t('engage.contact.fields.message_count', {
                                    count: form.message.length,
                                    max: messageMax,
                                })
                            }}
                        </p>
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
                            {{ t('engage.contact.consent') }}
                        </label>
                    </div>
                    <FieldError :id="`${id}-consent-error`" :message="form.errors.consent" />
                    <a
                        :href="url('privacy')"
                        class="ms-8 w-fit text-sm font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                    >
                        {{ t('engage.contact.privacy_link') }}
                    </a>
                </div>

                <!-- Honeypot: people never see or reach it; bots that fill it are dropped by the server. -->
                <div class="sr-only" aria-hidden="true">
                    <label :for="`${id}-hp`">{{ t('engage.contact.honeypot') }}</label>
                    <input
                        :id="`${id}-hp`"
                        v-model="form.hp_field"
                        type="text"
                        name="hp_field"
                        tabindex="-1"
                        autocomplete="off"
                    />
                </div>

                <div class="flex justify-end border-t border-sand-200 pt-5 dark:border-ink-800">
                    <Button type="submit" :loading="form.processing">
                        <Send class="size-4 rtl:-scale-x-100" aria-hidden="true" />
                        {{ form.processing ? t('engage.contact.submitting') : t('engage.contact.submit') }}
                    </Button>
                </div>
            </form>
        </template>
    </div>
</template>
