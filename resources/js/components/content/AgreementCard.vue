<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import IconBadge from '@/components/site/IconBadge.vue';
import { formatDate } from '@/lib/format';
import { langAttrs, type AgreementItem } from './types';

/**
 * A signed cooperation agreement: title, partner and dates.
 */
const props = defineProps<{
    agreement: AgreementItem;
}>();

const { t, locale } = useI18n();

const signedOn = computed(() => formatDate(props.agreement.signed_on, locale.value));
const validUntil = computed(() => formatDate(props.agreement.expires_on, locale.value));
</script>

<template>
    <article
        class="flex h-full gap-4 rounded-2xl border border-sand-200 bg-white p-5 dark:border-ink-700 dark:bg-ink-900"
    >
        <IconBadge name="handshake" tone="secondary" />
        <div class="flex min-w-0 flex-col gap-1">
            <h4 v-bind="langAttrs(agreement.title_lang)" class="font-semibold text-ink-900 dark:text-sand-50">
                {{ agreement.title }}
            </h4>
            <p
                v-if="agreement.partner"
                v-bind="langAttrs(agreement.partner_lang)"
                class="text-sm text-ink-700 dark:text-ink-200"
            >
                {{ agreement.partner }}
            </p>
            <p v-if="signedOn" class="text-sm text-ink-600 dark:text-ink-300">
                {{ t('content.partners.signed_on', { date: signedOn }) }}
            </p>
            <p v-if="validUntil" class="text-sm text-ink-600 dark:text-ink-300">
                {{ t('content.partners.valid_until', { date: validUntil }) }}
            </p>
        </div>
    </article>
</template>
