<script setup lang="ts">
import { computed } from 'vue';
import { langAttrs } from '@/components/landing/attributes';
import IconBadge from '@/components/site/IconBadge.vue';
import ResponsiveImage from '@/components/site/ResponsiveImage.vue';
import SectionShell from '@/components/site/SectionShell.vue';
import type { ImageSource, LocaleCode, PublicPageKey, PublicSection } from '@/types';

/**
 * Concrete examples for an audience page (contract §3.2 `use_cases`): illustrated cards with the related cause.
 */
interface UseCase {
    key: string;
    icon: string;
    image: ImageSource | null;
    cause: { slug: string; name: string } | null;
    title: string;
    text: string | null;
    text_lang?: LocaleCode;
}

const props = defineProps<{
    section: PublicSection<{ items: UseCase[] }>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();

const items = computed(() => props.section.data.items);
</script>

<template>
    <SectionShell :section="section">
        <ul class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="item in items"
                :key="item.key"
                class="flex flex-col overflow-hidden rounded-card border border-sand-200 bg-white shadow-soft dark:border-ink-800 dark:bg-ink-900"
            >
                <div class="relative">
                    <ResponsiveImage
                        v-if="item.image"
                        :image="{ ...item.image, alt: '' }"
                        sizes="(min-width: 1024px) 30vw, (min-width: 768px) 45vw, 92vw"
                        img-class="aspect-[16/10] h-auto w-full object-cover"
                    />
                    <IconBadge :name="item.icon" class="absolute start-5 -bottom-6 shadow-soft" />
                </div>
                <div class="flex flex-1 flex-col gap-2 p-5 pt-9">
                    <p
                        v-if="item.cause"
                        class="w-fit rounded-full bg-secondary-50 px-2.5 py-0.5 text-xs font-semibold text-secondary-800 dark:bg-secondary-950 dark:text-secondary-200"
                    >
                        {{ item.cause.name }}
                    </p>
                    <h3 class="text-lg font-bold text-ink-900 dark:text-sand-50">{{ item.title }}</h3>
                    <p
                        v-if="item.text"
                        v-bind="langAttrs(item.text_lang)"
                        class="leading-relaxed text-ink-600 dark:text-ink-300"
                    >
                        {{ item.text }}
                    </p>
                </div>
            </li>
        </ul>
    </SectionShell>
</template>
