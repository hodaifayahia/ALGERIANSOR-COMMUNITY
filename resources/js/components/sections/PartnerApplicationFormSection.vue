<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import PartnerApplicationForm from '@/components/partners/PartnerApplicationForm.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import type { SectionComponentProps, SelectOption } from '@/types';

/**
 * `partner_application_form` (Phase 3 contract §3.2, §8.3): the Phase 2 "Become a partner" form embedded in
 * `/for-partners#apply`, posting to `partners.apply.store` with `redirect_to` so the visitor comes back here and sees
 * the thank-you state. Data from App\Support\PublicSite\Sections\Presenters\PartnerApplicationFormPresenter (the
 * props of PartnerApplicationFormProps, shared with the Phase 2 page).
 */
defineProps<
    SectionComponentProps<{
        applicationsOpen: boolean;
        organizationTypes: SelectOption[];
        interests: SelectOption[];
        consentVersion: string;
        rejectedRetentionDays: number;
        messageMaxLength: number;
        redirect_to: string | null;
    }>
>();

const { t } = useI18n();
const { url } = usePublicSite();
</script>

<template>
    <SectionShell :section="section" tone="sand">
        <PartnerApplicationForm
            :applications-open="section.data.applicationsOpen"
            :organization-types="section.data.organizationTypes"
            :interests="section.data.interests"
            :rejected-retention-days="section.data.rejectedRetentionDays"
            :message-max-length="section.data.messageMaxLength"
            :redirect-to="section.data.redirect_to"
            :home-url="url('home')"
            :privacy-url="url('privacy')"
            :terms-url="url('terms')"
            :thanks-title="t('partners.section.success_title')"
            :thanks-text="t('partners.section.success_text')"
            :heading-level="3"
            placement="for_partners"
        />
    </SectionShell>
</template>
