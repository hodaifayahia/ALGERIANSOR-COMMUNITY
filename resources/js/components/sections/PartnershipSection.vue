<script setup lang="ts">
import { ArrowRight, BadgeCheck } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs } from '@/components/landing/attributes';
import LandingLink from '@/components/landing/LandingLink.vue';
import IconBadge from '@/components/site/IconBadge.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import type { LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * The partnership (contract §3.2 `partnership`): the three parties as a diagram (faculty — ALGERIANSOR COMMUNITY —
 * students, connected in reading order) and the agreement status badge (from AgreementSource).
 */
interface Party {
    key: string;
    name: string;
    subtitle: string | null;
    role: string | null;
    detail: string | null;
    detail_lang?: LocaleCode;
    icon: string;
    logo: string | null;
    url: string | null;
}

interface PartnershipData {
    diagram_label: string | null;
    parties: Party[];
    agreement: {
        label: string | null;
        status: string;
        signed_at: string | null;
        link_label: string | null;
        link_href: string | null;
    } | null;
}

const props = defineProps<{
    section: PublicSection<PartnershipData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();
const { formatDate } = useLocale();

const data = computed(() => props.section.data);

const tones: Record<string, 'primary' | 'secondary' | 'accent'> = {
    faculty: 'primary',
    algeriansor: 'accent',
    students: 'secondary',
};
</script>

<template>
    <SectionShell :section="section" centered>
        <figure class="flex flex-col gap-8">
            <ol class="relative grid gap-5 md:grid-cols-3" :aria-label="data.diagram_label ?? undefined">
                <li
                    v-for="(party, index) in data.parties"
                    :key="party.key"
                    class="relative flex flex-col items-center gap-3 rounded-card border border-sand-200 bg-white p-6 text-center shadow-soft dark:border-ink-800 dark:bg-ink-900"
                >
                    <span
                        v-if="index < data.parties.length - 1"
                        class="absolute start-1/2 top-full h-5 w-0.5 bg-sand-300 md:start-full md:top-1/2 md:h-0.5 md:w-5 dark:bg-ink-700"
                        aria-hidden="true"
                    />
                    <img
                        v-if="party.logo"
                        :src="party.logo"
                        :alt="t('landing.hero.trust.university_logo_alt')"
                        class="h-14 w-auto"
                        loading="lazy"
                        decoding="async"
                    />
                    <IconBadge v-else :name="party.icon" :tone="tones[party.key] ?? 'primary'" />
                    <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">
                        <a v-if="party.url" :href="party.url" rel="noopener" class="underline-offset-4 hover:underline">
                            {{ party.name }}
                        </a>
                        <template v-else>{{ party.name }}</template>
                    </h3>
                    <p v-if="party.subtitle" class="-mt-2 text-sm text-ink-500 dark:text-ink-400">
                        {{ party.subtitle }}
                    </p>
                    <p
                        v-if="party.role"
                        class="rounded-full bg-sand-100 px-3 py-1 text-sm font-semibold text-primary-800 dark:bg-ink-800 dark:text-primary-200"
                    >
                        {{ party.role }}
                    </p>
                    <p
                        v-if="party.detail"
                        v-bind="langAttrs(party.detail_lang)"
                        class="text-sm leading-relaxed text-ink-600 dark:text-ink-300"
                    >
                        {{ party.detail }}
                    </p>
                </li>
            </ol>

            <figcaption
                v-if="data.agreement"
                class="mx-auto flex flex-col items-center gap-2 rounded-card bg-primary-50 px-5 py-4 text-center sm:flex-row sm:gap-4 dark:bg-primary-950"
            >
                <span class="inline-flex items-center gap-2 font-semibold text-primary-900 dark:text-primary-100">
                    <BadgeCheck class="size-5" aria-hidden="true" />
                    <span v-if="data.agreement.label">{{ data.agreement.label }}:</span>
                    {{ t(`landing.partnership.statuses.${data.agreement.status}`) }}
                </span>
                <span v-if="data.agreement.signed_at" class="text-sm text-ink-600 dark:text-ink-300">
                    {{ t('landing.partnership.signed_on', { date: formatDate(data.agreement.signed_at) }) }}
                </span>
                <LandingLink
                    v-if="data.agreement.link_href && data.agreement.link_label"
                    :href="data.agreement.link_href"
                    class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ data.agreement.link_label }}
                    <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                </LandingLink>
            </figcaption>
        </figure>
    </SectionShell>
</template>
