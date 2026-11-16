<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const { t } = useI18n();

const form = useForm({
    password: '',
});

const formEl = useTemplateRef<HTMLFormElement>('formEl');

function submit(): void {
    form.post(routes.confirmPassword, {
        onError: () => void focusFirstInvalid(formEl.value),
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('auth.confirm.title')"
        :heading="t('auth.confirm.heading')"
        :description="t('auth.confirm.description')"
    >
        <form ref="formEl" class="flex flex-col gap-5" novalidate @submit.prevent="submit">
            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="t('auth.fields.password')"
                :error="form.errors.password"
                required
            >
                <PasswordInput
                    :id="id"
                    v-model="form.password"
                    name="password"
                    autocomplete="current-password"
                    required
                    autofocus
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <Button type="submit" size="lg" block :loading="form.processing">{{ t('auth.confirm.submit') }}</Button>
        </form>
    </AuthLayout>
</template>
