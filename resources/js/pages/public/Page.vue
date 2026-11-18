<script setup lang="ts">
import { defineAsyncComponent, hydrateOnVisible, type Component } from 'vue';
import FallbackSection from '@/components/sections/FallbackSection.vue';
import SeoHead from '@/components/seo/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { PublicPageProps, PublicSection, SectionTypeValue } from '@/types';

/**
 * Every section-builder page of the public site (contract §10.2): the layout, the head metadata and the page's
 * sections in order. Section components are found by convention (`components/sections/<Studly>Section.vue`) and
 * loaded lazily; the first section hydrates at once, the others when they come near the viewport. Unknown types
 * render FallbackSection. In the admin preview, hidden sections are dimmed and empty or hidden ones show their hint.
 */
const props = defineProps<PublicPageProps>();

// FallbackSection is imported statically above: left out of the lazy glob so Vite can split the others (QA-007).
const sectionModules = import.meta.glob<{ default: Component }>([
    '../../components/sections/*Section.vue',
    '!../../components/sections/FallbackSection.vue',
]);

const definitions = new Map<string, Component>();

function componentFile(type: SectionTypeValue): string {
    const studly = type
        .split('_')
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join('');

    return `../../components/sections/${studly}Section.vue`;
}

function sectionComponent(section: PublicSection, index: number): Component {
    const file = componentFile(section.type);
    const loader = sectionModules[file];

    if (loader === undefined || file.endsWith('/FallbackSection.vue')) {
        return FallbackSection;
    }

    const cacheKey = `${file}|${index === 0 ? 'eager' : 'visible'}`;
    const cached = definitions.get(cacheKey);

    if (cached !== undefined) {
        return cached;
    }

    const definition = defineAsyncComponent({
        loader,
        hydrate: index === 0 ? undefined : hydrateOnVisible({ rootMargin: '200px' }),
    });

    definitions.set(cacheKey, definition);

    return definition;
}
</script>

<template>
    <PublicLayout :title="props.seo.title">
        <SeoHead :seo="props.seo" />

        <template v-for="(section, index) in props.sections" :key="section.id">
            <div
                v-if="props.preview"
                class="relative"
                :class="
                    section.hidden ? 'opacity-60 outline-2 outline-offset-[-4px] outline-accent-500 outline-dashed' : ''
                "
                :data-section-type="section.type"
            >
                <p
                    v-if="section.admin_hint"
                    class="mx-auto mt-4 max-w-7xl rounded-control bg-accent-50 px-4 py-2 text-sm text-accent-900 dark:bg-accent-950 dark:text-accent-100"
                >
                    <a
                        v-if="section.admin_url"
                        :href="section.admin_url"
                        target="_top"
                        class="underline underline-offset-4"
                    >
                        {{ section.admin_hint }}
                    </a>
                    <span v-else>{{ section.admin_hint }}</span>
                </p>
                <component
                    :is="sectionComponent(section, index)"
                    :section="section"
                    :page-key="props.pageKey"
                    :preview="true"
                />
            </div>
            <component
                :is="sectionComponent(section, index)"
                v-else
                :section="section"
                :page-key="props.pageKey"
                :preview="false"
            />
        </template>
    </PublicLayout>
</template>
