<script setup lang="ts">
import { HandHeart, Lightbulb, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Card from '@/components/ui/Card.vue';
import { useLocale } from '@/composables/useLocale';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Public SRFP showcase `/projects` (Phase 7 contract §8.3, ADR P7-G): accepted, in-progress and completed projects
 * whose team lead consented, as cards (title, summary, field, causes, status, team size, votes once voting closed),
 * filtered by field on the client. No personal names.
 */
interface PublicProject {
    uuid: string;
    title: string;
    summary: string;
    category: string;
    category_label: string;
    status: string;
    status_label: string;
    causes: string[];
    team_size: number;
    votes: number | null;
}

const props = defineProps<{
    projects: PublicProject[];
    categories: Record<string, string>;
}>();

const { t } = useI18n();
const { formatNumber } = useLocale();

const selected = ref<string | null>(null);

const presentCategories = computed(() =>
    Object.entries(props.categories).filter(([value]) => props.projects.some((project) => project.category === value)),
);

const visible = computed(() =>
    selected.value === null ? props.projects : props.projects.filter((project) => project.category === selected.value),
);

const chipClass = (active: boolean): string =>
    [
        'rounded-full px-4 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600',
        active
            ? 'bg-primary-700 text-white dark:bg-primary-300 dark:text-ink-900'
            : 'bg-sand-100 text-ink-800 hover:bg-sand-200 dark:bg-ink-800 dark:text-sand-100 dark:hover:bg-ink-700',
    ].join(' ');
</script>

<template>
    <PublicLayout :title="t('projects.title')">
        <section class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('projects.title') }}</h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('projects.intro') }}</p>
            </header>

            <Card v-if="projects.length === 0" class="flex flex-col items-start gap-4">
                <Lightbulb class="size-10 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ t('projects.empty') }}</p>
            </Card>

            <template v-else>
                <div
                    v-if="presentCategories.length > 1"
                    role="group"
                    :aria-label="t('projects.filter_label')"
                    class="flex flex-wrap gap-2"
                >
                    <button
                        type="button"
                        :class="chipClass(selected === null)"
                        :aria-pressed="selected === null"
                        @click="selected = null"
                    >
                        {{ t('projects.all') }}
                    </button>
                    <button
                        v-for="[value, label] in presentCategories"
                        :key="value"
                        type="button"
                        :class="chipClass(selected === value)"
                        :aria-pressed="selected === value"
                        @click="selected = value"
                    >
                        {{ label }}
                    </button>
                </div>

                <ul role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="project in visible" :key="project.uuid" :data-project="project.uuid">
                        <Card class="flex h-full flex-col gap-4">
                            <div class="flex flex-wrap items-center gap-2 text-xs font-medium">
                                <span
                                    class="rounded-full bg-primary-50 px-3 py-1 text-primary-800 dark:bg-primary-900/40 dark:text-primary-200"
                                >
                                    {{ project.category_label }}
                                </span>
                                <span
                                    class="rounded-full bg-sand-100 px-3 py-1 text-ink-800 dark:bg-ink-800 dark:text-sand-100"
                                >
                                    {{ project.status_label }}
                                </span>
                            </div>
                            <h2 class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ project.title }}</h2>
                            <p class="leading-relaxed text-ink-700 dark:text-ink-200">{{ project.summary }}</p>
                            <ul v-if="project.causes.length > 0" role="list" class="flex flex-wrap gap-2">
                                <li
                                    v-for="cause in project.causes"
                                    :key="cause"
                                    class="rounded-md border border-ink-200 px-2 py-0.5 text-xs text-ink-700 dark:border-ink-700 dark:text-ink-200"
                                >
                                    {{ cause }}
                                </li>
                            </ul>
                            <div
                                class="mt-auto flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-ink-600 dark:text-ink-300"
                            >
                                <span class="flex items-center gap-1.5">
                                    <Users class="size-4" aria-hidden="true" />
                                    {{ t('projects.team_size', { count: formatNumber(project.team_size) }) }}
                                </span>
                                <span v-if="project.votes !== null" class="flex items-center gap-1.5">
                                    <HandHeart class="size-4" aria-hidden="true" />
                                    {{ t('projects.votes', { count: formatNumber(project.votes) }) }}
                                </span>
                            </div>
                        </Card>
                    </li>
                </ul>
            </template>
        </section>
    </PublicLayout>
</template>
