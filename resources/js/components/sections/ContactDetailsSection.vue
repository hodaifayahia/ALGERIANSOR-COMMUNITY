<script setup lang="ts">
import { Clock, Globe, Mail, MapPin, Phone } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import EmptyState from '@/components/site/EmptyState.vue';
import MapFacade from '@/components/site/MapFacade.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { ImageSource, LocaleCode, SectionComponentProps, SocialNetwork } from '@/types';

/**
 * `contact_details` (Phase 3 contract §3.2): e-mail, phone, address, office hours and the response-time note, a static
 * map image with a plain OpenStreetMap link (nothing loads from a third party until the link is followed, P3-G), and
 * the social links. The press variant (/media-kit) shows the press e-mail address and no map. Data from
 * App\Support\PublicSite\Sections\Presenters\ContactDetailsPresenter; every URL is already safe.
 */
defineProps<
    SectionComponentProps<{
        press: boolean;
        email: string | null;
        phone: string | null;
        address: string | null;
        address_lang: LocaleCode | null;
        office_hours: string | null;
        office_hours_lang: LocaleCode | null;
        response_time_note: string | null;
        response_time_note_lang: LocaleCode | null;
        map_url: string | null;
        map_image: ImageSource | null;
        map_heading: string | null;
        social: { network: SocialNetwork; url: string }[];
        social_heading: string | null;
    }>
>();

const { t } = useI18n();

const direction = (lang: LocaleCode | null): 'rtl' | 'ltr' | undefined =>
    lang === null ? undefined : lang === 'ar' ? 'rtl' : 'ltr';

/** `tel:` links keep digits and a leading plus only. */
const telHref = (phone: string): string => `tel:${phone.replace(/[^\d+]/g, '')}`;
</script>

<template>
    <SectionShell :section="section" :tone="section.data.press ? 'plain' : 'sand'">
        <EmptyState v-if="section.source === 'empty'" :text="t('engage.details.empty_state')" icon="mail-check" />

        <div v-else class="grid gap-10 lg:grid-cols-2">
            <div class="flex flex-col gap-8">
                <dl class="flex flex-col gap-5">
                    <div v-if="section.data.email" class="flex items-start gap-3">
                        <dt class="flex items-center gap-2 font-semibold text-ink-900 dark:text-sand-50">
                            <Mail class="size-5 shrink-0 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                            <span class="sr-only">{{
                                section.data.press ? t('engage.details.press_email') : t('engage.details.email')
                            }}</span>
                        </dt>
                        <dd>
                            <a
                                :href="`mailto:${section.data.email}`"
                                dir="ltr"
                                class="font-medium text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ section.data.email }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="section.data.phone" class="flex items-start gap-3">
                        <dt class="flex items-center gap-2 font-semibold text-ink-900 dark:text-sand-50">
                            <Phone class="size-5 shrink-0 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                            <span class="sr-only">{{ t('engage.details.phone') }}</span>
                        </dt>
                        <dd>
                            <a
                                :href="telHref(section.data.phone)"
                                dir="ltr"
                                class="font-medium text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            >
                                {{ section.data.phone }}
                            </a>
                        </dd>
                    </div>
                    <div v-if="section.data.address" class="flex items-start gap-3">
                        <dt class="flex items-center gap-2 font-semibold text-ink-900 dark:text-sand-50">
                            <MapPin class="size-5 shrink-0 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                            <span class="sr-only">{{ t('engage.details.address') }}</span>
                        </dt>
                        <dd
                            class="text-ink-700 dark:text-ink-200"
                            :lang="section.data.address_lang ?? undefined"
                            :dir="direction(section.data.address_lang)"
                        >
                            {{ section.data.address }}
                        </dd>
                    </div>
                    <div v-if="section.data.office_hours" class="flex items-start gap-3">
                        <dt class="flex items-center gap-2 font-semibold text-ink-900 dark:text-sand-50">
                            <Clock class="size-5 shrink-0 text-primary-700 dark:text-primary-300" aria-hidden="true" />
                            <span class="sr-only">{{ t('engage.details.office_hours') }}</span>
                        </dt>
                        <dd
                            class="text-ink-700 dark:text-ink-200"
                            :lang="section.data.office_hours_lang ?? undefined"
                            :dir="direction(section.data.office_hours_lang)"
                        >
                            {{ section.data.office_hours }}
                        </dd>
                    </div>
                </dl>

                <p
                    v-if="section.data.response_time_note"
                    class="text-sm leading-relaxed text-ink-600 dark:text-ink-300"
                    :lang="section.data.response_time_note_lang ?? undefined"
                    :dir="direction(section.data.response_time_note_lang)"
                >
                    {{ section.data.response_time_note }}
                </p>

                <div v-if="section.data.social.length > 0" class="flex flex-col gap-3">
                    <h3 v-if="section.data.social_heading" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                        {{ section.data.social_heading }}
                    </h3>
                    <ul class="flex flex-wrap gap-3">
                        <li v-for="link in section.data.social" :key="link.network">
                            <a
                                :href="link.url"
                                :target="link.network === 'email' ? undefined : '_blank'"
                                :rel="link.network === 'email' ? undefined : 'noopener noreferrer'"
                                class="inline-flex min-h-11 items-center gap-2 rounded-control border border-sand-300 bg-white px-3 text-sm font-medium text-ink-800 transition-colors hover:border-primary-600 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100"
                            >
                                <component
                                    :is="link.network === 'email' ? Mail : Globe"
                                    class="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {{
                                    link.network === 'email'
                                        ? t('engage.social.write_to_us')
                                        : t('engage.social.follow_on', {
                                              network: t(`engage.social.networks.${link.network}`),
                                          })
                                }}
                                <span v-if="link.network !== 'email'" class="sr-only">{{
                                    t('engage.details.new_tab')
                                }}</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div v-if="section.data.map_url" class="flex flex-col gap-3">
                <h3 v-if="section.data.map_heading" class="text-lg font-bold text-ink-900 dark:text-sand-50">
                    {{ section.data.map_heading }}
                </h3>
                <MapFacade
                    :image="section.data.map_image"
                    :url="section.data.map_url"
                    :label="t('engage.details.map_link')"
                />
            </div>
        </div>
    </SectionShell>
</template>
