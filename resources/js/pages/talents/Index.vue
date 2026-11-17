<script setup lang="ts">
import { Briefcase, GraduationCap, Sparkles } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import Card from '@/components/ui/Card.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Public talents page `/talents` (Phase 8 contract §8.3, ADR P8-B): profiles whose owner chose `public` with consent,
 * as cards (initials, name, institution, headline, short bio, categories, skills, open to opportunities), without
 * contact data, links or files.
 */
interface PublicTalent {
    uuid: string;
    name: string;
    initials: string;
    headline: string;
    bio: string | null;
    categories: string[];
    skills: string[];
    open_to_opportunities: boolean;
    institution: string | null;
}

defineProps<{
    talents: PublicTalent[];
}>();

const { t } = useI18n();
</script>

<template>
    <PublicLayout :title="t('talents.title')">
        <section class="mx-auto flex max-w-6xl flex-col gap-8 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-3">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('talents.title') }}</h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('talents.intro') }}</p>
            </header>

            <Card v-if="talents.length === 0" class="flex flex-col items-start gap-4">
                <Sparkles class="size-10 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                <p class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ t('talents.empty') }}</p>
            </Card>

            <ul v-else role="list" class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="talent in talents" :key="talent.uuid" :data-talent="talent.uuid">
                    <Card class="flex h-full flex-col gap-4">
                        <div class="flex items-center gap-3">
                            <span
                                class="flex size-12 shrink-0 items-center justify-center rounded-full bg-primary-100 text-lg font-bold text-primary-800 dark:bg-primary-900 dark:text-primary-100"
                                aria-hidden="true"
                                >{{ talent.initials }}</span
                            >
                            <div class="flex min-w-0 flex-col">
                                <h2 class="truncate text-lg font-bold text-ink-900 dark:text-sand-50">
                                    {{ talent.name }}
                                </h2>
                                <p
                                    v-if="talent.institution"
                                    class="flex items-center gap-1.5 text-sm text-ink-600 dark:text-ink-300"
                                >
                                    <GraduationCap class="size-4 shrink-0" aria-hidden="true" />
                                    <span class="truncate">{{ talent.institution }}</span>
                                </p>
                            </div>
                        </div>

                        <p class="font-semibold text-primary-800 dark:text-primary-200">{{ talent.headline }}</p>

                        <p v-if="talent.bio" class="leading-relaxed text-ink-700 dark:text-ink-200">{{ talent.bio }}</p>

                        <ul
                            v-if="talent.categories.length"
                            role="list"
                            class="flex flex-wrap gap-2"
                            :aria-label="t('talents.categories')"
                        >
                            <li
                                v-for="category in talent.categories"
                                :key="category"
                                class="rounded-full bg-sand-100 px-2.5 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-ink-200"
                            >
                                {{ category }}
                            </li>
                        </ul>

                        <ul
                            v-if="talent.skills.length"
                            role="list"
                            class="flex flex-wrap gap-2"
                            :aria-label="t('talents.skills')"
                        >
                            <li
                                v-for="skill in talent.skills"
                                :key="skill"
                                class="rounded-md border border-sand-300 px-2 py-0.5 text-xs text-ink-700 dark:border-ink-700 dark:text-ink-200"
                            >
                                {{ skill }}
                            </li>
                        </ul>

                        <p
                            v-if="talent.open_to_opportunities"
                            class="mt-auto flex items-center gap-1.5 text-sm font-medium text-primary-700 dark:text-primary-300"
                        >
                            <Briefcase class="size-4 shrink-0" aria-hidden="true" />
                            {{ t('talents.open') }}
                        </p>
                    </Card>
                </li>
            </ul>
        </section>
    </PublicLayout>
</template>
