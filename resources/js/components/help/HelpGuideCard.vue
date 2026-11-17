<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { HelpGuideCard } from '@/components/help/types';

/**
 * A help guide card: title (link), summary and the roles it is written for ("everyone" when it targets every role).
 */
const props = defineProps<{
    guide: HelpGuideCard;
}>();

const { t } = useI18n();

const ALL_ROLES_COUNT = 6;
const isForEveryone = computed(() => props.guide.roles.length >= ALL_ROLES_COUNT);
</script>

<template>
    <article
        class="flex h-full flex-col gap-3 rounded-card border border-sand-200 bg-white p-5 shadow-sm transition hover:border-primary-300 dark:border-ink-700 dark:bg-ink-900"
        :data-guide="guide.key"
    >
        <h3 class="text-lg font-semibold text-ink-900 dark:text-sand-50">
            <Link :href="guide.url" class="text-primary-700 underline-offset-4 hover:underline dark:text-primary-300">
                {{ guide.title }}
            </Link>
        </h3>
        <p class="flex-1 text-sm leading-relaxed text-ink-700 dark:text-ink-200">{{ guide.summary }}</p>
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="text-ink-600 dark:text-ink-300">{{ t('help.for_roles') }}</span>
            <span
                v-if="isForEveryone"
                class="rounded-full bg-sand-100 px-2.5 py-0.5 font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
            >
                {{ t('help.everyone') }}
            </span>
            <template v-else>
                <span
                    v-for="role in guide.roles"
                    :key="role"
                    class="rounded-full bg-sand-100 px-2.5 py-0.5 font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                >
                    {{ t(`help.roles.${role}`) }}
                </span>
            </template>
        </div>
    </article>
</template>
