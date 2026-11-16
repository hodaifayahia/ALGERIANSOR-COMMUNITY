<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Alert from '@/components/ui/Alert.vue';
import Button from '@/components/ui/Button.vue';
import Checkbox from '@/components/ui/Checkbox.vue';
import Field from '@/components/ui/Field.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const props = defineProps<{
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const { t } = useI18n();
const page = usePage();

/** Fortify's status after a password reset ("Your password has been reset"). */
const status = computed(() => page.props.flash.status);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const formEl = useTemplateRef<HTMLFormElement>('formEl');

function submit(): void {
    form.post(routes.login, {
        onError: () => void focusFirstInvalid(formEl.value),
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('auth.login.title')"
        :heading="t('auth.login.heading')"
        :description="t('auth.login.description')"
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
                    autocomplete="username"
                    inputmode="email"
                    dir="ltr"
                    required
                    autofocus
                    :placeholder="t('auth.fields.email_placeholder')"
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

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
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                />
            </Field>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <Checkbox id="remember" v-model="form.remember" name="remember" />
                    <label for="remember" class="text-sm text-ink-800 dark:text-sand-100">{{
                        t('auth.fields.remember')
                    }}</label>
                </div>
                <Link
                    v-if="props.canResetPassword"
                    :href="routes.forgotPassword"
                    class="text-sm font-medium text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('auth.login.forgot') }}
                </Link>
            </div>

            <Button type="submit" size="lg" block :loading="form.processing">{{ t('auth.login.submit') }}</Button>
        </form>

        <p v-if="props.canRegister" class="mt-8 text-center text-sm text-ink-600 dark:text-ink-300">
            {{ t('auth.login.no_account') }}
            <Link
                :href="routes.register"
                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ t('auth.login.register') }}
            </Link>
        </p>
    </AuthLayout>
</template>
