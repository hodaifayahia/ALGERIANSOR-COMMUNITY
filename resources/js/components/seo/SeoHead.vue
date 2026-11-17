<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { h, onMounted, watch } from 'vue';
import { track } from '@/lib/tracking';
import type { SeoData } from '@/types';

/**
 * Head metadata of a public page (contract §5.2): description, canonical, hreflang alternates, robots, Open Graph,
 * Twitter and JSON-LD. The JSON-LD script is rendered with a render function because Vue templates drop `<script>`
 * tags; Inertia's head renderer emits its string child verbatim (the server escaped `<` and `>` for a script tag).
 *
 * Also counts the page view (first-party, contract §7.1): once on mount and whenever the canonical URL changes, so
 * every public page that renders SeoHead is counted once per visit (nothing is sent during SSR or in the preview).
 */
const props = defineProps<{
    seo: SeoData;
}>();

// Inertia's <Head> resolves function nodes by calling them, so this one always returns a vnode (guarded by v-if).
const JsonLd = () => h('script', { type: 'application/ld+json', 'head-key': 'json-ld' }, props.seo.json_ld ?? '');

onMounted(() => track('page_view'));

watch(
    () => props.seo.canonical,
    (current, previous) => {
        if (current !== previous) {
            track('page_view');
        }
    },
);
</script>

<template>
    <Head :title="seo.title">
        <meta v-if="seo.description" head-key="description" name="description" :content="seo.description" />
        <link head-key="canonical" rel="canonical" :href="seo.canonical" />
        <link
            v-for="alternate in seo.alternates"
            :key="alternate.hreflang"
            :head-key="`alternate-${alternate.hreflang}`"
            rel="alternate"
            :hreflang="alternate.hreflang"
            :href="alternate.href"
        />
        <meta head-key="robots" name="robots" :content="seo.robots" />
        <meta head-key="og:type" property="og:type" :content="seo.og.type" />
        <meta head-key="og:title" property="og:title" :content="seo.og.title" />
        <meta
            v-if="seo.og.description"
            head-key="og:description"
            property="og:description"
            :content="seo.og.description"
        />
        <meta head-key="og:url" property="og:url" :content="seo.og.url" />
        <meta head-key="og:site_name" property="og:site_name" :content="seo.og.site_name" />
        <meta head-key="og:locale" property="og:locale" :content="seo.og.locale" />
        <meta
            v-for="locale in seo.og.locale_alternates"
            :key="locale"
            :head-key="`og:locale:alternate-${locale}`"
            property="og:locale:alternate"
            :content="locale"
        />
        <meta head-key="og:image" property="og:image" :content="seo.og.image.url" />
        <meta head-key="og:image:width" property="og:image:width" :content="String(seo.og.image.width)" />
        <meta head-key="og:image:height" property="og:image:height" :content="String(seo.og.image.height)" />
        <meta head-key="og:image:alt" property="og:image:alt" :content="seo.og.image.alt" />
        <meta head-key="twitter:card" name="twitter:card" :content="seo.twitter.card" />
        <meta head-key="twitter:title" name="twitter:title" :content="seo.og.title" />
        <meta
            v-if="seo.og.description"
            head-key="twitter:description"
            name="twitter:description"
            :content="seo.og.description"
        />
        <meta head-key="twitter:image" name="twitter:image" :content="seo.og.image.url" />
        <meta head-key="twitter:image:alt" name="twitter:image:alt" :content="seo.og.image.alt" />
        <JsonLd v-if="seo.json_ld" />
    </Head>
</template>
