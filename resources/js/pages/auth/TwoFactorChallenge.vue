<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { KeyRound, Smartphone } from '@lucide/vue';
import { nextTick, ref, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import { focusFirstInvalid } from '@/components/ui/focus-first-invalid';
import Input from '@/components/ui/Input.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { routes } from '@/lib/routes';

const { t } = useI18n();

const recovery = ref(false);
const fields = useTemplateRef<HTMLDivElement>('fields');

const form = useForm({
    code: '',
    recovery_code: '',
});

async function toggleMode(): Promise<void> {
    recovery.value = !recovery.value;
    form.clearErrors();
    form.reset('code', 'recovery_code');

    await nextTick();
    fields.value?.querySelector('input')?.focus();
}

/**
 * Arabic keyboards may type Arabic-Indic (٠-٩) or Eastern Arabic-Indic (۰-۹) digits, which the server compares as
 * they are: map them to ASCII digits (in both ranges the low four bits are the digit's value) and drop spaces.
 */
function toAsciiDigits(value: string): string {
    return value.replace(/\s+/g, '').replace(/[٠-٩۰-۹]/g, (digit) => String(digit.charCodeAt(0) & 0x0f));
}

function submit(): void {
    form.transform((data) =>
        recovery.value ? { recovery_code: data.recovery_code } : { code: toAsciiDigits(data.code) },
    ).post(routes.twoFactorChallenge, {
        onError: () => void focusFirstInvalid(fields.value),
        onFinish: () => form.reset('code', 'recovery_code'),
    });
}
</script>

<template>
    <AuthLayout
        :title="t('auth.two_factor.title')"
        :heading="t('auth.two_factor.heading')"
        :description="recovery ? t('auth.two_factor.description_recovery') : t('auth.two_factor.description_code')"
    >
        <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
            <div ref="fields">
                <Field
                    v-if="!recovery"
                    v-slot="{ id, describedBy, invalid }"
                    :label="t('auth.fields.code')"
                    :hint="t('auth.two_factor.code_hint')"
                    :error="form.errors.code"
                    required
                >
                    <Input
                        :id="id"
                        v-model="form.code"
                        name="code"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]*"
                        maxlength="6"
                        dir="ltr"
                        required
                        autofocus
                        class="text-center font-mono text-xl tracking-[0.5em]"
                        :invalid="invalid"
                        :aria-describedby="describedBy"
                    />
                </Field>
                <Field
                    v-else
                    v-slot="{ id, describedBy, invalid }"
                    :label="t('auth.fields.recovery_code')"
                    :error="form.errors.recovery_code"
                    required
                >
                    <Input
                        :id="id"
                        v-model="form.recovery_code"
                        name="recovery_code"
                        autocomplete="off"
                        autocapitalize="none"
                        spellcheck="false"
                        dir="ltr"
                        required
                        class="font-mono"
                        :invalid="invalid"
                        :aria-describedby="describedBy"
                    />
                </Field>
            </div>

            <Button type="submit" size="lg" block :loading="form.processing">{{ t('auth.two_factor.submit') }}</Button>

            <button
                type="button"
                class="inline-flex items-center justify-center gap-2 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300"
                @click="toggleMode"
            >
                <Smartphone v-if="recovery" class="size-4" aria-hidden="true" />
                <KeyRound v-else class="size-4" aria-hidden="true" />
                {{ recovery ? t('auth.two_factor.use_code') : t('auth.two_factor.use_recovery') }}
            </button>
        </form>
    </AuthLayout>
</template>
