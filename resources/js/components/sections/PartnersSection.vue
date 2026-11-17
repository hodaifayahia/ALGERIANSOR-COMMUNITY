<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AgreementCard from '@/components/content/AgreementCard.vue';
import type { PartnerGroup, PartnersData } from '@/components/content/types';
import EmptyState from '@/components/site/EmptyState.vue';
import LogoMarquee from '@/components/site/LogoMarquee.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * Partners and agreements (contract §3.2): public partner organisations grouped by display tier (logo, or a monogram
 * tile until a logo is uploaded), signed agreements, and the invitation to become a partner.
 */
const props = defineProps<{
    section: PublicSection<PartnersData>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();

function groupLabel(group: PartnerGroup): string {
    return group.tier === null ? t('content.partners.other') : t(`content.partners.tiers.${group.tier}`);
}

function isAnchor(href: string): boolean {
    return href.startsWith('#');
}

const hasPartners = (): boolean => props.section.data.groups.length > 0;
</script>

<template>
    <SectionShell :section="section">
        <template v-if="hasPartners()">
            <div class="flex flex-col gap-10">
                <div v-for="group in section.data.groups" :key="group.tier ?? 'other'" class="flex flex-col gap-4">
                    <h3 class="text-lg font-semibold text-ink-900 dark:text-sand-50">{{ groupLabel(group) }}</h3>
                    <LogoMarquee
                        :label="`${t('content.partners.marquee_label')} — ${groupLabel(group)}`"
                        :items="group.items"
                    />
                </div>
            </div>
            <div v-if="section.data.agreements.length > 0" class="mt-12 flex flex-col gap-4">
                <h3 class="text-lg font-semibold text-ink-900 dark:text-sand-50">
                    {{ t('content.partners.agreements_heading') }}
                </h3>
                <ul class="grid gap-4 md:grid-cols-2">
                    <li v-for="agreement in section.data.agreements" :key="agreement.id">
                        <AgreementCard :agreement="agreement" />
                    </li>
                </ul>
            </div>
        </template>
        <EmptyState
            v-else
            icon="handshake"
            :text="t('content.partners.empty_state')"
            :action="
                section.data.become_partner_href
                    ? { label: t('content.partners.become_partner'), href: section.data.become_partner_href }
                    : undefined
            "
        />
        <template v-if="hasPartners() && section.data.become_partner_href" #actions>
            <a
                v-if="isAnchor(section.data.become_partner_href)"
                :href="section.data.become_partner_href"
                class="inline-flex min-h-11 items-center rounded-full bg-primary-700 px-6 font-semibold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
            >
                {{ t('content.partners.become_partner') }}
            </a>
            <Link
                v-else
                :href="section.data.become_partner_href"
                class="inline-flex min-h-11 items-center rounded-full bg-primary-700 px-6 font-semibold text-white hover:bg-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
            >
                {{ t('content.partners.become_partner') }}
            </Link>
        </template>
    </SectionShell>
</template>
