<script setup lang="ts">
import { ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import IconBadge from '@/components/site/IconBadge.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import { mirrorClass } from '@/composables/useDirection';
import { formatDate } from '@/lib/format';
import { langAttrs, type MediaMentionItem } from './types';

/**
 * One media mention: outlet (logo or kind icon), kind, date and headline; the headline links to the piece when it is
 * online (new tab, announced to screen readers). Demo items never link.
 */
const props = defineProps<{
    mention: MediaMentionItem;
}>();

const { t, locale } = useI18n();

const actionLabel = computed(() => {
    switch (props.mention.kind) {
        case 'tv':
            return t('content.media.watch');
        case 'radio':
        case 'podcast':
            return t('content.media.listen');
        default:
            return t('content.media.read');
    }
});

const date = computed(() => formatDate(props.mention.published_on, locale.value));
</script>

<template>
    <article
        class="flex h-full flex-col gap-4 rounded-2xl border border-sand-200 bg-white p-6 dark:border-ink-700 dark:bg-ink-900"
    >
        <div class="flex items-center gap-3">
            <span
                v-if="mention.logo"
                class="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white"
            >
                <ResponsiveImage :image="mention.logo" sizes="48px" img-class="size-full object-contain" />
            </span>
            <IconBadge v-else :name="mention.icon" tone="neutral" />
            <div class="flex min-w-0 flex-col">
                <p v-bind="langAttrs(mention.outlet_lang)" class="font-semibold text-ink-900 dark:text-sand-50">
                    {{ mention.outlet }}
                </p>
                <p class="text-sm text-ink-600 dark:text-ink-300">
                    {{ t(`content.media.types.${mention.kind}`) }}
                    <template v-if="date">
                        ·
                        <time :datetime="mention.published_on ?? undefined">{{ date }}</time>
                    </template>
                </p>
            </div>
        </div>
        <h3
            v-bind="langAttrs(mention.title_lang)"
            class="grow text-base leading-relaxed font-semibold text-ink-800 dark:text-ink-100"
        >
            {{ mention.title }}
        </h3>
        <a
            v-if="mention.url"
            :href="mention.url"
            :hreflang="mention.piece_lang ?? undefined"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex min-h-6 items-center gap-1 text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
        >
            {{ actionLabel }}
            <ExternalLink class="size-4" :class="mirrorClass" aria-hidden="true" />
            <span class="sr-only">{{ t('content.media.new_tab') }}</span>
        </a>
    </article>
</template>
