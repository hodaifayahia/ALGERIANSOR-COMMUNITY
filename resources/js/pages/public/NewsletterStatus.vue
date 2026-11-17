<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, MailX } from '@lucide/vue';
import { computed, type Component } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Result pages of the newsletter double opt-in and unsubscribe links (Phase 3 contract §8.2), never indexed:
 * confirmed (with a plain link to the unsubscribe page), invalid or expired link, the unsubscribe confirmation (one
 * button posting to the same signed URL, so the address is deleted only on purpose and mail-client link scanners
 * cannot unsubscribe anyone) and unsubscribed.
 */
const props = defineProps<{
    status: 'confirmed' | 'invalid' | 'unsubscribe' | 'unsubscribed';
    unsubscribeUrl?: string;
}>();

const { t } = useI18n();
const { url } = usePublicSite();

const form = useForm({});

const content = computed<{ icon: Component; title: string; text: string; tone: string }>(() => {
    switch (props.status) {
        case 'confirmed':
            return {
                icon: CircleCheck,
                title: t('engage.newsletter.status.confirmed_title'),
                text: t('engage.newsletter.status.confirmed_text'),
                tone: 'text-secondary-600 dark:text-secondary-400',
            };
        case 'unsubscribe':
            return {
                icon: MailX,
                title: t('engage.newsletter.status.unsubscribe_title'),
                text: t('engage.newsletter.status.unsubscribe_text'),
                tone: 'text-primary-700 dark:text-primary-300',
            };
        case 'unsubscribed':
            return {
                icon: CircleCheck,
                title: t('engage.newsletter.status.unsubscribed_title'),
                text: t('engage.newsletter.status.unsubscribed_text'),
                tone: 'text-secondary-600 dark:text-secondary-400',
            };
        default:
            return {
                icon: CircleAlert,
                title: t('engage.newsletter.status.invalid_title'),
                text: t('engage.newsletter.status.invalid_text'),
                tone: 'text-accent-600 dark:text-accent-400',
            };
    }
});

function unsubscribe(): void {
    if (props.unsubscribeUrl) {
        form.post(props.unsubscribeUrl);
    }
}
</script>

<template>
    <PublicLayout :title="content.title">
        <Head>
            <meta name="robots" content="noindex, nofollow" />
        </Head>

        <div class="mx-auto flex max-w-2xl flex-col px-4 py-16 sm:px-6 sm:py-24" :data-status="status">
            <Card class="flex flex-col items-start gap-5">
                <component :is="content.icon" :class="['size-10', content.tone]" aria-hidden="true" />
                <p class="text-sm font-semibold text-ink-600 dark:text-ink-300">
                    {{ t('engage.newsletter.status.page_title') }}
                </p>
                <h1 class="text-2xl font-bold text-ink-900 sm:text-3xl dark:text-sand-50">{{ content.title }}</h1>
                <p class="leading-relaxed text-ink-700 dark:text-ink-200">{{ content.text }}</p>

                <form v-if="status === 'unsubscribe' && unsubscribeUrl" @submit.prevent="unsubscribe">
                    <Button type="submit" :loading="form.processing">
                        {{ t('engage.newsletter.status.unsubscribe_button') }}
                    </Button>
                </form>

                <p v-if="status === 'confirmed' && unsubscribeUrl" class="text-sm text-ink-600 dark:text-ink-300">
                    <a
                        :href="unsubscribeUrl"
                        class="font-semibold text-primary-700 underline underline-offset-4 hover:decoration-2 dark:text-primary-300"
                        >{{ t('engage.newsletter.status.unsubscribe_link') }}</a
                    >
                </p>

                <p v-if="status === 'unsubscribed'" class="text-sm text-ink-600 dark:text-ink-300">
                    {{ t('engage.newsletter.status.resubscribe') }}
                </p>

                <Button :href="url('home')" variant="outline">{{ t('engage.newsletter.status.back_home') }}</Button>
            </Card>
        </div>
    </PublicLayout>
</template>
