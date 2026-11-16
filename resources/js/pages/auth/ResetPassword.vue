<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const props = defineProps<{
    email: string;
    token: string;
}>();

const { t } = useI18n();

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const formEl = useTemplateRef<HTMLFormElement>('formEl');

function submit(): void {
    form.post(routes.resetPassword, {
        onError: () => void focusFirstInvalid(formEl.value),
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('auth.reset.title')"
        :heading="t('auth.reset.heading')"
        :description="t('auth.reset.description')"
    >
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
                    autocomplete="username"
                    dir="ltr"
                    required
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="t('auth.fields.password')"
                :hint="t('auth.register.fields.password_hint')"
                :error="form.errors.password"
                required
            >
                <PasswordInput
                    :id="id"
                    v-model="form.password"
                    name="password"
                    autocomplete="new-password"
                    required
                    autofocus
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="t('auth.fields.password_confirmation')"
                :error="form.errors.password_confirmation"
                required
            >
                <PasswordInput
                    :id="id"
                    v-model="form.password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <Button type="submit" size="lg" block :loading="form.processing">{{ t('auth.reset.submit') }}</Button>
        </form>
    </AuthLayout>
</template>
