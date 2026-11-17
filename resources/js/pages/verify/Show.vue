<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { BadgeCheck, CircleSlash, SearchX } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Input from '@/components/ui/Input.vue';
import Label from '@/components/ui/Label.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Public certificate verification `/verify` and `/verify/{code}` (Phase 8 contract §8.3, ADR P8-K): a code form and the
 * result (valid, revoked, not found) with the holder name and title only.
 */
const props = defineProps<{
    code: string | null;
    result: { status: 'valid' | 'revoked' | 'not_found'; holder_name?: string; title?: string } | null;
    formUrl: string;
}>();

const { t } = useI18n();
const input = ref(props.code ?? '');
const submitting = ref(false);

function submit(): void {
    const value = input.value.trim().replace(/\s+/g, '');

    if (value === '' || !/^[A-Za-z0-9-]{1,32}$/.test(value)) {
        return;
    }

    submitting.value = true;
    router.get(
        `${props.formUrl.replace(/\/$/, '')}/${encodeURIComponent(value)}`,
        {},
        {
            onFinish: () => {
                submitting.value = false;
            },
        },
    );
}
</script>

<template>
    <PublicLayout :title="t('verify.title')">
        <section class="mx-auto flex max-w-3xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('verify.title') }}</h1>
                <p class="leading-relaxed text-ink-700 dark:text-ink-200">{{ t('verify.intro') }}</p>
            </header>

            <Card>
                <form class="flex flex-col gap-4 sm:flex-row sm:items-end" @submit.prevent="submit">
                    <div class="flex flex-1 flex-col gap-2">
                        <Label for="certificate-code">{{ t('verify.code_label') }}</Label>
                        <Input
                            id="certificate-code"
                            v-model="input"
                            name="code"
                            dir="ltr"
                            autocomplete="off"
                            autocapitalize="characters"
                            spellcheck="false"
                            maxlength="32"
                            :placeholder="t('verify.code_placeholder')"
                            class="text-start font-mono tracking-wider uppercase"
                        />
                    </div>
                    <Button type="submit" :loading="submitting">{{ t('verify.submit') }}</Button>
                </form>
            </Card>

            <Card
                v-if="result"
                :data-status="result.status"
                role="status"
                aria-live="polite"
                class="flex flex-col gap-4"
            >
                <div class="flex items-center gap-3">
                    <BadgeCheck
                        v-if="result.status === 'valid'"
                        class="size-8 shrink-0 text-primary-700 dark:text-primary-300"
                        aria-hidden="true"
                    />
                    <CircleSlash
                        v-else-if="result.status === 'revoked'"
                        class="size-8 shrink-0 text-red-700 dark:text-red-400"
                        aria-hidden="true"
                    />
                    <SearchX v-else class="size-8 shrink-0 text-ink-500 dark:text-ink-300" aria-hidden="true" />
                    <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                        {{ t(`verify.statuses.${result.status}`) }}
                    </p>
                </div>

                <dl v-if="result.holder_name" class="grid gap-3 sm:grid-cols-[auto_1fr] sm:gap-x-6">
                    <dt class="text-sm font-medium text-ink-600 dark:text-ink-300">{{ t('verify.holder') }}</dt>
                    <dd class="font-semibold text-ink-900 dark:text-sand-50">{{ result.holder_name }}</dd>
                    <dt class="text-sm font-medium text-ink-600 dark:text-ink-300">
                        {{ t('verify.certificate_title') }}
                    </dt>
                    <dd class="text-ink-900 dark:text-sand-50">{{ result.title }}</dd>
                    <dt class="text-sm font-medium text-ink-600 dark:text-ink-300">{{ t('verify.code_label') }}</dt>
                    <dd dir="ltr" class="text-start font-mono text-ink-900 dark:text-sand-50">{{ code }}</dd>
                </dl>
            </Card>
        </section>
    </PublicLayout>
</template>
