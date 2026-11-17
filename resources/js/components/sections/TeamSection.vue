<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import TeamCard from '@/components/content/TeamCard.vue';
import type { TeamData } from '@/components/content/types';
import EmptyState from '@/components/site/EmptyState.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * The team (contract §3.2): published members of the ALGERIANSOR COMMUNITY team and the university coordinators,
 * by group.
 */
defineProps<{
    section: PublicSection<TeamData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <SectionShell :section="section">
        <div v-if="section.data.groups.length > 0" class="flex flex-col gap-12">
            <div v-for="group in section.data.groups" :key="group.group" class="flex flex-col gap-5">
                <h3 class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                    {{ t(`content.team.groups.${group.group}`) }}
                </h3>
                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="member in group.items" :key="member.id">
                        <TeamCard :member="member" />
                    </li>
                </ul>
            </div>
        </div>
        <EmptyState v-else icon="users" :text="t('content.team.empty_state')" />
    </SectionShell>
</template>
