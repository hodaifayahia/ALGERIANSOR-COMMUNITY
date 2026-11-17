<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs, type MissionVisionValuesData } from '@/components/pages/types';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { SectionComponentProps } from '@/types';

/**
 * `mission_vision_values` (/about): the company's mission and vision side by side, then its value cards with icons.
 */
const props = defineProps<SectionComponentProps<MissionVisionValuesData>>();
const { t } = useI18n();

const data = computed(() => props.section.data);
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <div class="grid gap-6 md:grid-cols-2">
            <article
                v-if="data.mission"
                class="flex flex-col gap-3 rounded-2xl bg-white p-6 shadow-soft dark:bg-ink-900"
            >
                <h3 class="text-base font-semibold text-primary-700 dark:text-primary-300">
                    {{ data.mission_label ?? t('pages.mission.mission') }}
                </h3>
                <p
                    v-bind="langAttrs(data.mission_lang)"
                    class="text-lg leading-relaxed text-ink-800 dark:text-sand-100"
                >
                    {{ data.mission }}
                </p>
            </article>
            <article
                v-if="data.vision"
                class="flex flex-col gap-3 rounded-2xl bg-white p-6 shadow-soft dark:bg-ink-900"
            >
                <h3 class="text-base font-semibold text-primary-700 dark:text-primary-300">
                    {{ data.vision_label ?? t('pages.mission.vision') }}
                </h3>
                <p v-bind="langAttrs(data.vision_lang)" class="text-lg leading-relaxed text-ink-800 dark:text-sand-100">
                    {{ data.vision }}
                </p>
            </article>
        </div>

        <div v-if="data.values.length > 0" class="mt-12 flex flex-col gap-6">
            <h3 class="text-2xl font-bold text-ink-900 dark:text-sand-50">
                {{ data.values_heading ?? t('pages.mission.values') }}
            </h3>
            <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="(value, index) in data.values"
                    :key="index"
                    class="flex flex-col gap-3 rounded-2xl border border-sand-200 bg-white p-6 dark:border-ink-700 dark:bg-ink-900"
                >
                    <IconBadge :name="value.icon" />
                    <h4
                        v-bind="langAttrs(value.title_lang)"
                        class="text-lg font-semibold text-ink-900 dark:text-sand-50"
                    >
                        {{ value.title }}
                    </h4>
                    <p
                        v-if="value.description"
                        v-bind="langAttrs(value.description_lang)"
                        class="text-ink-700 dark:text-ink-200"
                    >
                        {{ value.description }}
                    </p>
                </li>
            </ul>
        </div>
    </SectionShell>
</template>
