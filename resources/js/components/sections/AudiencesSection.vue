<script setup lang="ts">
import { ArrowRight } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { langAttrs } from '@/components/landing/attributes';
import LandingButton from '@/components/landing/LandingButton.vue';
import LandingLink from '@/components/landing/LandingLink.vue';
import IconBadge from '@/components/site/IconBadge.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import { mirrorClass } from '@/composables/useDirection';
import { ILLUSTRATED_AVATAR_COUNT, illustratedAvatarUrl } from '@/lib/avatars';
import type { ImageSource, LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * "Made for you" (contract §3.2 `audiences`): one card per audience with its image, a small group of illustrated
 * avatars (decorative), value, call to action (tracked with the placement `audiences`) and "learn more" link.
 */
interface AudienceCard {
    key: string;
    icon: string;
    image: ImageSource | null;
    title: string;
    value: string | null;
    value_lang?: LocaleCode;
    cta: string | null;
    cta_href: string | null;
    more_href: string | null;
}

const props = defineProps<{
    section: PublicSection<{ cards: AudienceCard[] }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const { t } = useI18n();

const cards = computed(() => props.section.data.cards);

/** Three illustrated people per audience (public/images/avatars); other audiences get three derived from their key. */
const AUDIENCE_AVATARS: Record<string, number[]> = {
    students: [1, 7, 9],
    teachers: [4, 3, 5],
    partners: [2, 6, 8],
    leadership: [3, 2, 6],
};

function audienceAvatars(key: string): string[] {
    const presets =
        AUDIENCE_AVATARS[key] ?? [0, 1, 2].map((offset) => ((key.length + offset * 3) % ILLUSTRATED_AVATAR_COUNT) + 1);

    return presets.map((preset) => illustratedAvatarUrl(preset));
}
</script>

<template>
    <SectionShell :section="section" centered>
        <ul class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <li
                v-for="card in cards"
                :key="card.key"
                class="flex flex-col overflow-hidden rounded-xl border border-sand-200 bg-white dark:border-ink-800 dark:bg-ink-900"
            >
                <ResponsiveImage
                    v-if="card.image"
                    :image="{ ...card.image, alt: '' }"
                    sizes="(min-width: 1280px) 22vw, (min-width: 640px) 45vw, 92vw"
                    img-class="aspect-[16/10] h-auto w-full object-cover"
                />
                <div
                    class="relative z-10 flex px-5"
                    :class="card.image ? '-mt-7' : 'mt-5'"
                    aria-hidden="true"
                    data-testid="audience-avatars"
                >
                    <img
                        v-for="(avatar, index) in audienceAvatars(card.key)"
                        :key="avatar"
                        :src="avatar"
                        alt=""
                        width="56"
                        height="56"
                        loading="lazy"
                        decoding="async"
                        class="size-14 rounded-full bg-sand-50 ring-4 ring-white dark:bg-ink-800 dark:ring-ink-900"
                        :class="index > 0 ? '-ms-3' : ''"
                    />
                </div>
                <div class="flex flex-1 flex-col gap-3 p-5">
                    <div class="flex items-center gap-3">
                        <IconBadge :name="card.icon" tone="neutral" />
                        <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ card.title }}</h3>
                    </div>
                    <p
                        v-if="card.value"
                        v-bind="langAttrs(card.value_lang)"
                        class="flex-1 leading-relaxed text-ink-600 dark:text-ink-300"
                    >
                        {{ card.value }}
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        <LandingButton
                            v-if="card.cta && card.cta_href"
                            :href="card.cta_href"
                            placement="audiences"
                            size="md"
                        >
                            {{ card.cta }}
                        </LandingButton>
                        <LandingLink
                            v-if="card.more_href"
                            :href="card.more_href"
                            :event="null"
                            class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                        >
                            {{ t('landing.common.learn_more') }}
                            <span class="sr-only">: {{ card.title }}</span>
                            <ArrowRight class="size-4" :class="mirrorClass" aria-hidden="true" />
                        </LandingLink>
                    </div>
                </div>
            </li>
        </ul>
    </SectionShell>
</template>
