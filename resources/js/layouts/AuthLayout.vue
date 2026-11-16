<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { BadgeCheck, HandHeart, Lightbulb } from '@lucide/vue';
import { ConfigProvider } from 'reka-ui';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/brand/AppLogo.vue';
import FlashMessages from '@/components/FlashMessages.vue';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';
import { useLocale } from '@/composables/useLocale';
import { routes } from '@/lib/routes';
import { cn } from '@/lib/utils';

/**
 * Split-screen layout of the authentication and account pages: a brand panel (logo, promise, zellige pattern) on
 * the start side from `lg` up, and the form panel. On phones the brand panel becomes a compact header.
 */
const props = withDefaults(
    defineProps<{
        title: string;
        heading: string;
        description?: string | null;
        /** Wider form column (registration wizard). */
        wide?: boolean;
    }>(),
    {
        description: null,
        wide: false,
    },
);

const page = usePage();
const { t } = useI18n();
const { direction } = useLocale();

const app = computed(() => page.props.app);
const year = new Date().getFullYear();

const points = computed(() => [
    { icon: Lightbulb, text: t('brand.points.learn') },
    { icon: HandHeart, text: t('brand.points.act') },
    { icon: BadgeCheck, text: t('brand.points.prove') },
]);
</script>

<template>
    <ConfigProvider :dir="direction" :locale="app.locale">
        <Head :title="props.title" />

        <div class="min-h-dvh bg-sand-50 lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] dark:bg-ink-950">
            <a
                href="#main"
                class="sr-only z-50 rounded-control bg-primary-700 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:start-4 focus:top-4"
            >
                {{ t('app.skip_to_content') }}
            </a>

            <aside
                class="relative hidden overflow-hidden bg-linear-to-br from-primary-700 via-primary-800 to-secondary-900 text-white lg:flex lg:min-h-dvh lg:flex-col lg:justify-between lg:p-10 xl:p-14"
            >
                <div
                    class="pointer-events-none absolute inset-0 bg-zellige opacity-70 brightness-0 invert"
                    aria-hidden="true"
                />

                <Link
                    :href="routes.home"
                    class="relative z-10 inline-flex w-fit rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                >
                    <AppLogo size="lg" plate />
                    <span class="sr-only">{{ t('nav.home') }}</span>
                </Link>

                <div class="relative z-10 flex max-w-lg flex-col gap-8">
                    <p class="text-sm font-semibold tracking-wide text-primary-100 uppercase">
                        {{ t('brand.program') }}
                    </p>
                    <p class="font-display text-4xl leading-snug xl:text-5xl">{{ app.tagline }}</p>
                    <p class="text-lg leading-relaxed text-primary-50">{{ t('brand.auth_text') }}</p>
                    <ul class="flex flex-col gap-4">
                        <li v-for="point in points" :key="point.text" class="flex items-start gap-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                <component :is="point.icon" class="size-5" aria-hidden="true" />
                            </span>
                            <span class="pt-1.5 text-base text-primary-50">{{ point.text }}</span>
                        </li>
                    </ul>
                </div>

                <p class="relative z-10 text-sm text-primary-100">{{ t('brand.partnership') }}</p>
            </aside>

            <div class="flex min-h-dvh flex-col">
                <header class="flex items-center justify-between gap-3 px-4 py-4 sm:px-8">
                    <Link
                        :href="routes.home"
                        class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-600 lg:invisible"
                    >
                        <AppLogo size="sm" with-name />
                        <span class="sr-only">{{ t('nav.home') }}</span>
                    </Link>
                    <div class="flex items-center gap-2">
                        <LocaleSwitcher />
                        <ThemeToggle />
                    </div>
                </header>

                <main id="main" class="flex flex-1 justify-center px-4 pt-4 pb-10 sm:px-8 sm:pt-8 lg:items-center">
                    <div :class="cn('w-full', props.wide ? 'max-w-2xl' : 'max-w-md')">
                        <div class="mb-8 flex flex-col gap-2">
                            <h1 class="text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl dark:text-sand-50">
                                {{ props.heading }}
                            </h1>
                            <p v-if="props.description" class="text-base text-ink-600 dark:text-ink-300">
                                {{ props.description }}
                            </p>
                        </div>

                        <FlashMessages />

                        <slot />
                    </div>
                </main>

                <footer
                    class="flex flex-col items-center gap-2 px-4 pb-6 text-center text-xs text-ink-600 sm:px-8 dark:text-ink-300"
                >
                    <nav :aria-label="t('footer.legal')" class="flex flex-wrap justify-center gap-x-4 gap-y-1">
                        <Link :href="routes.privacy" class="underline-offset-4 hover:underline">{{
                            t('footer.privacy')
                        }}</Link>
                        <Link :href="routes.terms" class="underline-offset-4 hover:underline">{{
                            t('footer.terms')
                        }}</Link>
                    </nav>
                    <p>{{ t('app.copyright', { year, name: app.name }) }}</p>
                </footer>
            </div>
        </div>
    </ConfigProvider>
</template>
