<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import MediaMentionCard from '@/components/content/MediaMentionCard.vue';
import type { MediaMentionsData } from '@/components/content/types';
import EmptyState from '@/components/site/EmptyState.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * "In the media" (contract §3.2): the latest articles and programmes about the programme.
 */
defineProps<{
    section: PublicSection<MediaMentionsData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <ul v-if="section.data.items.length > 0" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <li v-for="mention in section.data.items" :key="mention.id">
                <MediaMentionCard :mention="mention" />
            </li>
        </ul>
        <EmptyState v-else icon="newspaper" :text="t('content.media.empty_state')" />
    </SectionShell>
</template>
