<script setup lang="ts">
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs } from '@/components/landing/attributes';
import LandingLink from '@/components/landing/LandingLink.vue';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * The ten pillars of the programme (contract §3.2 `pillars`): a card per pillar; pillars whose module is not open
 * yet say "Coming soon" and have no link.
 */
interface Pillar {
    key: string;
    code: string | null;
    icon: string;
    name: string;
    value: string | null;
    value_lang?: LocaleCode;
    href: string | null;
    available: boolean;
}

const props = defineProps<{
    section: PublicSection<{ items: Pillar[] }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();

const items = computed(() => props.section.data.items);
</script>

<template>
    <SectionShell :section="section" centered>
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <li
                v-for="pillar in items"
                :key="pillar.key"
                class="flex flex-col gap-3 rounded-card border border-sand-200 bg-white p-5 text-start shadow-soft dark:border-ink-800 dark:bg-ink-900"
            >
                <div class="flex items-center justify-between gap-2">
                    <IconBadge :name="pillar.icon" :tone="pillar.available ? 'primary' : 'neutral'" />
                    <span
                        v-if="pillar.code"
                        class="rounded-md bg-sand-100 px-2 py-0.5 font-mono text-xs font-semibold text-ink-600 dark:bg-ink-800 dark:text-ink-300"
                        dir="ltr"
                        lang="en"
                    >
                        {{ pillar.code }}
                    </span>
                </div>
                <h3 class="font-bold text-ink-900 dark:text-sand-50">{{ pillar.name }}</h3>
                <p
                    v-if="pillar.value"
                    v-bind="langAttrs(pillar.value_lang)"
                    class="flex-1 text-sm leading-relaxed text-ink-600 dark:text-ink-300"
                >
                    {{ pillar.value }}
                </p>
                <LandingLink
                    v-if="pillar.href"
                    :href="pillar.href"
                    :event="null"
                    class="inline-flex w-fit items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('landing.common.learn_more') }}
                    <span class="sr-only">: {{ pillar.name }}</span>
                    <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                </LandingLink>
                <span
                    v-else-if="!pillar.available"
                    class="w-fit rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-accent-900 dark:bg-accent-950 dark:text-accent-100"
                >
                    {{ t('landing.common.coming_soon') }}
                </span>
            </li>
        </ul>
    </SectionShell>
</template>
