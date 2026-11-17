<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import HelpGuideCard from '@/components/help/HelpGuideCard.vue';
import type { HelpGuideCard as HelpGuideCardData } from '@/components/help/types';
import SeoHead from '@/components/seo/SeoHead.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SeoData } from '@/types';

/**
 * Help centre index `/help` (Phase 11 contract §8.2): server-side search (`?q=`, debounced 300 ms, the form also works
 * without JavaScript), role guides then topic guides with their role chips, an empty state linking to the contact page.
 */
const props = defineProps<{
    guides: HelpGuideCardData[];
    query: string | null;
    results: HelpGuideCardData[] | null;
    seo: SeoData;
}>();

const { t } = useI18n();
const { url } = usePublicSite();

const term = ref(props.query ?? '');
const roleGuides = computed(() => props.guides.filter((guide) => guide.kind === 'role'));
const topicGuides = computed(() => props.guides.filter((guide) => guide.kind === 'topic'));

let timer: ReturnType<typeof setTimeout> | undefined;

function search(): void {
    clearTimeout(timer);
    const q = term.value.trim();

    router.get(url('help'), q === '' ? {} : { q }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['query', 'results'],
    });
}

watch(term, (value, previous) => {
    if (value.trim() === previous.trim()) {
        return;
    }

    clearTimeout(timer);
    timer = setTimeout(search, 300);
});

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <PublicLayout :title="seo.title">
        <SeoHead :seo="seo" />
        <section class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 sm:py-16">
            <header class="flex flex-col gap-4">
                <h1 class="text-3xl font-bold text-ink-900 sm:text-4xl dark:text-sand-50">{{ t('help.title') }}</h1>
                <p class="max-w-3xl leading-relaxed text-ink-700 dark:text-ink-200">{{ t('help.intro') }}</p>

                <form role="search" method="get" :action="url('help')" class="max-w-2xl" @submit.prevent="search">
                    <label for="help-search" class="mb-1.5 block text-sm font-semibold text-ink-800 dark:text-ink-100">
                        {{ t('help.search.label') }}
                    </label>
                    <div class="relative">
                        <Search
                            class="pointer-events-none absolute start-3 top-1/2 size-5 -translate-y-1/2 text-ink-500"
                            aria-hidden="true"
                        />
                        <input
                            id="help-search"
                            v-model="term"
                            type="search"
                            name="q"
                            maxlength="100"
                            autocomplete="off"
                            :placeholder="t('help.search.placeholder')"
                            class="w-full rounded-card border border-sand-200 bg-white py-3 ps-10 pe-4 text-ink-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/30 focus:outline-none dark:border-ink-700 dark:bg-ink-900 dark:text-sand-50"
                        />
                    </div>
                </form>
            </header>

            <section v-if="results !== null" aria-live="polite" class="flex flex-col gap-4" data-help-results>
                <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ t('help.search.results') }}</h2>
                <ul v-if="results.length > 0" role="list" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="guide in results" :key="guide.key">
                        <HelpGuideCard :guide="guide" />
                    </li>
                </ul>
                <div
                    v-else
                    class="flex flex-col items-start gap-3 rounded-card border border-dashed border-sand-200 p-6 dark:border-ink-700"
                >
                    <p class="text-ink-700 dark:text-ink-200">{{ t('help.search.empty') }}</p>
                    <Link
                        :href="url('contact')"
                        class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                    >
                        {{ t('help.contact_cta') }}
                    </Link>
                </div>
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ t('help.roles_heading') }}</h2>
                <ul role="list" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="guide in roleGuides" :key="guide.key">
                        <HelpGuideCard :guide="guide" />
                    </li>
                </ul>
            </section>

            <section class="flex flex-col gap-4">
                <h2 class="text-xl font-bold text-ink-900 dark:text-sand-50">{{ t('help.topics_heading') }}</h2>
                <ul role="list" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <li v-for="guide in topicGuides" :key="guide.key">
                        <HelpGuideCard :guide="guide" />
                    </li>
                </ul>
            </section>

            <p class="text-ink-700 dark:text-ink-200">
                <Link
                    :href="url('contact')"
                    class="font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                >
                    {{ t('help.contact_cta') }}
                </Link>
            </p>
        </section>
    </PublicLayout>
</template>
