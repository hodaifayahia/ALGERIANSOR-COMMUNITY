<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { computed, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import { mirrorClass } from '@/composables/useDirection';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const { t } = useI18n();
const page = usePage();

/** Fortify's translated confirmation ("We have emailed your password reset link"). */
const status = computed(() => page.props.flash.status);

const form = useForm({
    email: '',
});

const formEl = useTemplateRef<HTMLFormElement>('formEl');

function submit(): void {
    form.post(routes.forgotPassword, {
        onError: () => void focusFirstInvalid(formEl.value),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('auth.forgot.title')"
        :heading="t('auth.forgot.heading')"
        :description="t('auth.forgot.description')"
    >
        <Alert v-if="status" variant="success" class="mb-6">{{ status }}</Alert>

        <form ref="formEl" class="flex flex-col gap-5" novalidate @submit.prevent="submit">
            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="t('auth.fields.email')"
                :error="form.errors.email"
                required
            >
                <Input
                    :id="id"
                    v-model="form.email"
                    type="email"
                    name="email"
                    inputmode="email"
                    autocomplete="email"
                    dir="ltr"
                    required
                    autofocus
                    :placeholder="t('auth.fields.email_placeholder')"
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <Button type="submit" size="lg" block :loading="form.processing">{{ t('auth.forgot.submit') }}</Button>
        </form>

        <p class="mt-8 text-center text-sm">
            <Link
                :href="routes.login"
                class="inline-flex items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                <ArrowLeft class="size-4" :class="mirrorClass" aria-hidden="true" />
                {{ t('auth.forgot.back') }}
            </Link>
        </p>
    </AuthLayout>
</template>
