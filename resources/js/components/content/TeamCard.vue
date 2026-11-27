<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { mirrorClass } from '@/composables/useDirection';
import ContentAvatar from './ContentAvatar.vue';
import { langAttrs, type TeamMemberItem } from './types';

/**
 * A team member: photo (only with consent) or illustrated avatar, name in the page's script with the other spelling under it,
 * role, short bio and LinkedIn profile.
 */
defineProps<{
    member: TeamMemberItem;
}>();

const { t } = useI18n();
</script>

<template>
    <article
        class="flex h-full flex-col items-center gap-3 rounded-xl border border-sand-200 bg-white p-6 text-center dark:border-ink-700 dark:bg-ink-900"
    >
        <ContentAvatar
            :photo="member.photo"
            :initials="member.initials"
            :seed="member.name"
            :alt="t('content.team.photo_alt', { name: member.name })"
            size="lg"
        />
        <div class="flex flex-col gap-1">
            <p v-bind="langAttrs(member.name_lang)" class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                {{ member.name }}
            </p>
            <p
                v-if="member.other_name"
                v-bind="langAttrs(member.other_name_lang)"
                class="text-sm text-ink-500 dark:text-ink-400"
            >
                {{ member.other_name }}
            </p>
            <p
                v-if="member.role"
                v-bind="langAttrs(member.role_lang)"
                class="text-sm font-medium text-primary-700 dark:text-primary-300"
            >
                {{ member.role }}
            </p>
        </div>
        <p v-if="member.bio" v-bind="langAttrs(member.bio_lang)" class="text-sm text-ink-600 dark:text-ink-300">
            {{ member.bio }}
        </p>
        <a
            v-if="member.linkedin_url"
            :href="member.linkedin_url"
            target="_blank"
            rel="noopener noreferrer"
            class="mt-auto inline-flex min-h-6 items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
        >
            {{ t('content.team.linkedin', { name: member.name }) }}
            <ExternalLink class="size-4" :class="mirrorClass" aria-hidden="true" />
            <span class="sr-only">{{ t('content.media.new_tab') }}</span>
        </a>
    </article>
</template>
