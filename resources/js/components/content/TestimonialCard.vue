<script setup lang="ts">
import { Quote } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import VideoFacade from '@/components/site/VideoFacade.vue';
import ContentAvatar from './ContentAvatar.vue';
import { langAttrs, type TestimonialItem } from './types';

/**
 * One testimonial: the quote, the author (photo only with consent, else an illustrated avatar), their role or audience, the
 * context line and, with video consent, the click-to-load YouTube video.
 */
const props = defineProps<{
    item: TestimonialItem;
}>();

const { t } = useI18n();

const roleLine = computed(() => props.item.role ?? t(`content.testimonials.roles.${props.item.audience}`));
</script>

<template>
    <figure
        class="flex h-full flex-col gap-5 rounded-xl border border-sand-200 bg-white p-6 dark:border-ink-700 dark:bg-ink-900"
    >
        <Quote class="size-8 text-primary-600 rtl:-scale-x-100 dark:text-primary-300" aria-hidden="true" />
        <blockquote
            v-bind="langAttrs(item.quote_lang)"
            class="grow text-base leading-relaxed text-ink-800 dark:text-ink-100"
        >
            <p>{{ item.quote }}</p>
        </blockquote>
        <VideoFacade
            v-if="item.video_url"
            :url="item.video_url"
            :title="t('content.testimonials.play_video')"
            :poster="item.photo ? { ...item.photo, alt: '' } : null"
        />
        <figcaption class="flex items-center gap-3">
            <ContentAvatar :photo="item.photo" :initials="item.initials" :seed="item.name" alt="" />
            <span class="flex min-w-0 flex-col">
                <span v-bind="langAttrs(item.name_lang)" class="font-semibold text-ink-900 dark:text-sand-50">
                    {{ item.name }}
                </span>
                <span
                    v-bind="langAttrs(item.role ? item.role_lang : null)"
                    class="text-sm text-ink-600 dark:text-ink-300"
                >
                    {{ roleLine }}
                </span>
                <span
                    v-if="item.organization"
                    v-bind="langAttrs(item.organization_lang)"
                    class="text-sm text-ink-600 dark:text-ink-300"
                >
                    {{ item.organization }}
                </span>
                <span
                    v-if="item.context"
                    v-bind="langAttrs(item.context_lang)"
                    class="text-sm text-ink-500 dark:text-ink-400"
                >
                    {{ item.context }}
                </span>
            </span>
        </figcaption>
    </figure>
</template>
