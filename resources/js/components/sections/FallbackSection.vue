<script setup lang="ts">
import SectionShell from '@/components/site/SectionShell.vue';
import type { PublicPageKey, PublicSection } from '@/types';

/**
 * Section of a type whose owner has not added its component yet (contract P3-B, §10.2): its eyebrow, heading and
 * intro through SectionShell, so a page always renders while the tracks build their sections.
 */
defineProps<{
    section: PublicSection<unknown>;
    pageKey: PublicPageKey;
    preview: boolean;
}>();
</script>

<template>
    <SectionShell
        :section="section"
        :heading-level="section.type === 'hero' || section.type === 'page_hero' ? 1 : 2"
        :data-fallback-section="section.type"
    />
</template>
