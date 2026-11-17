<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Handshake } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import type { AgreementData } from '@/components/pages/types';
import SectionShell from '@/components/site/SectionShell.vue';
import { formatDate } from '@/lib/format';
import type { SectionComponentProps } from '@/types';

/**
 * `agreement` (/about): the cooperation agreement with the University of Ghardaïa as recorded in the company profile
 * (read through AgreementSource): status badge, parties, commitments with their progress, objectives and, once signed
 * or in force, the signing details. A proposed agreement is labelled as such, never presented as signed.
 */
const props = defineProps<SectionComponentProps<AgreementData>>();
const { t, locale } = useI18n();

const data = computed(() => props.section.data);
const agreement = computed(() => data.value.agreement);

function partyLabel(party: string | null): string | null {
    return party === 'university' || party === 'algeriansor' ? t(`pages.agreement.parties.${party}`) : null;
}

const dates = computed(() =>
    [
        { key: 'signed_at', value: agreement.value.signed_at },
        { key: 'start_date', value: agreement.value.start_date },
        { key: 'end_date', value: agreement.value.end_date },
    ].filter((date): date is { key: string; value: string } => date.value !== null),
);

const isExternal = computed(() => data.value.link_href !== null && /^https?:\/\//i.test(data.value.link_href));
const isAnchor = computed(() => data.value.link_href?.startsWith('#') === true);
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <article class="flex flex-col gap-8 rounded-2xl bg-white p-6 shadow-soft sm:p-8 dark:bg-ink-900">
            <header class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span
                        class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300"
                        aria-hidden="true"
                    >
                        <Handshake class="size-6" />
                    </span>
                    <div class="flex flex-col gap-1">
                        <h3 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ agreement.title }}</h3>
                        <p v-if="agreement.type_label" class="text-sm text-ink-600 dark:text-ink-300">
                            {{ agreement.type_label }}
                        </p>
                    </div>
                </div>
                <p
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-semibold"
                    :class="
                        agreement.shows_signing
                            ? 'bg-secondary-50 text-secondary-800 dark:bg-secondary-950 dark:text-secondary-200'
                            : 'bg-accent-50 text-accent-900 dark:bg-accent-950 dark:text-accent-100'
                    "
                    :data-status="agreement.status"
                >
                    <span class="sr-only">{{ t('pages.agreement.status') }}:</span>
                    {{ agreement.status_label }}
                </p>
            </header>

            <p v-if="agreement.is_proposed" class="text-ink-700 dark:text-ink-200">
                {{ t('pages.agreement.proposed_note') }}
            </p>

            <div v-if="agreement.parties.length > 0" class="flex flex-col gap-3">
                <h4 class="font-semibold text-ink-900 dark:text-sand-50">{{ t('pages.agreement.parties_heading') }}</h4>
                <ul class="grid gap-4 sm:grid-cols-2">
                    <li
                        v-for="(party, index) in agreement.parties"
                        :key="index"
                        class="flex flex-col gap-1 rounded-xl border border-sand-200 p-4 dark:border-ink-700"
                    >
                        <span class="font-semibold text-ink-900 dark:text-sand-50">{{ party.name }}</span>
                        <span v-if="party.represented_by" class="text-sm text-ink-600 dark:text-ink-300">
                            {{ party.represented_by }}
                        </span>
                    </li>
                </ul>
                <p v-if="data.lead_faculty" class="text-sm text-ink-600 dark:text-ink-300">
                    {{ t('pages.agreement.lead_faculty', { faculty: data.lead_faculty.name }) }}
                </p>
            </div>

            <div v-if="agreement.commitments.length > 0" class="flex flex-col gap-3">
                <h4 class="font-semibold text-ink-900 dark:text-sand-50">{{ t('pages.agreement.commitments') }}</h4>
                <ul class="flex flex-col gap-4">
                    <li v-for="(commitment, index) in agreement.commitments" :key="index" class="flex flex-col gap-2">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <span class="text-ink-800 dark:text-sand-100">{{ commitment.text }}</span>
                            <span v-if="partyLabel(commitment.party)" class="text-sm text-ink-500 dark:text-ink-400">
                                {{ partyLabel(commitment.party) }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3">
                            <div
                                class="h-2 flex-1 overflow-hidden rounded-full bg-sand-200 dark:bg-ink-700"
                                role="progressbar"
                                :aria-valuenow="commitment.progress"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                :aria-label="t('pages.agreement.progress_label', { commitment: commitment.text })"
                            >
                                <div
                                    class="h-full rounded-full bg-primary-600"
                                    :style="{ width: `${commitment.progress}%` }"
                                />
                            </div>
                            <span
                                class="w-12 text-end text-sm font-semibold text-ink-700 tabular-nums dark:text-ink-200"
                            >
                                {{ commitment.progress }}%
                            </span>
                        </div>
                    </li>
                </ul>
            </div>

            <div v-if="agreement.objectives" class="flex flex-col gap-2">
                <h4 class="font-semibold text-ink-900 dark:text-sand-50">{{ t('pages.agreement.objectives') }}</h4>
                <p class="leading-relaxed whitespace-pre-line text-ink-700 dark:text-ink-200">
                    {{ agreement.objectives }}
                </p>
            </div>

            <dl v-if="dates.length > 0 || agreement.reference" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div v-for="date in dates" :key="date.key" class="flex flex-col gap-0.5">
                    <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t(`pages.agreement.dates.${date.key}`) }}</dt>
                    <dd class="font-semibold text-ink-900 dark:text-sand-50">
                        <time :datetime="date.value">{{ formatDate(date.value, locale) }}</time>
                    </dd>
                </div>
                <div v-if="agreement.reference" class="flex flex-col gap-0.5">
                    <dt class="text-sm text-ink-500 dark:text-ink-400">{{ t('pages.agreement.reference') }}</dt>
                    <dd class="font-semibold text-ink-900 dark:text-sand-50" dir="ltr">{{ agreement.reference }}</dd>
                </div>
            </dl>

            <div v-if="agreement.signatories.length > 0" class="flex flex-col gap-3">
                <h4 class="font-semibold text-ink-900 dark:text-sand-50">{{ t('pages.agreement.signatories') }}</h4>
                <ul class="grid gap-4 sm:grid-cols-2">
                    <li v-for="(signatory, index) in agreement.signatories" :key="index" class="flex flex-col gap-0.5">
                        <span class="font-semibold text-ink-900 dark:text-sand-50">{{ signatory.name }}</span>
                        <span v-if="signatory.title" class="text-sm text-ink-600 dark:text-ink-300">{{
                            signatory.title
                        }}</span>
                        <span v-if="partyLabel(signatory.party)" class="text-sm text-ink-500 dark:text-ink-400">
                            {{ partyLabel(signatory.party) }}
                        </span>
                    </li>
                </ul>
            </div>
        </article>

        <template v-if="data.link_href && data.link_label" #actions>
            <a
                v-if="isExternal"
                :href="data.link_href"
                rel="noopener"
                target="_blank"
                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ data.link_label }}
            </a>
            <a
                v-else-if="isAnchor"
                :href="data.link_href"
                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ data.link_label }}
            </a>
            <Link
                v-else
                :href="data.link_href"
                class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
            >
                {{ data.link_label }}
            </Link>
        </template>
    </SectionShell>
</template>
