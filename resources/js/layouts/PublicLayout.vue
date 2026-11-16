<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { LogOut, Menu, X } from '@lucide/vue';
import { ConfigProvider } from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, ref, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/brand/AppLogo.vue';
import FlashMessages from '@/components/FlashMessages.vue';
import Button from '@/components/ui/Button.vue';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';
import { useLocale } from '@/composables/useLocale';
import { routes } from '@/lib/routes';

/**
 * Public pages: sticky header (logo, navigation, language, appearance, sign-in and "Join now"), content, footer.
 * The navigation entries point to the Phase 2 pages and stay inactive until those pages exist.
 * Below `lg` the navigation moves into the panel of the menu button, so it is reachable at every width; from `md`
 * the sign-in actions stay in the header, so the panel does not repeat them.
 */
const props = withDefaults(
    defineProps<{
        title?: string | null;
    }>(),
    {
        title: null,
    },
);

const page = usePage();
const { t } = useI18n();
const { direction } = useLocale();
const menuId = useId();

const app = computed(() => page.props.app);
const user = computed(() => page.props.auth.user);
const year = new Date().getFullYear();
const menuOpen = ref(false);
const menuToggle = useTemplateRef<HTMLButtonElement>('menuToggle');
const menuPanel = useTemplateRef<HTMLDivElement>('menuPanel');

/** The "Become a partner" link (Phase 2) marks itself as the current page on the partner form. */
const onPartnerApply = computed(() => page.url.split('?')[0] === routes.partnerApply);

/** Phase 2 builds these pages; `available` turns each entry into a link once its page exists. */
const navigation = computed(() =>
    (['about', 'initiatives', 'events', 'projects', 'talents', 'partners', 'news'] as const).map((key) => ({
        key,
        label: t(`nav.${key}`),
        available: false,
    })),
);

function closeMenu(): void {
    menuOpen.value = false;
}

/** Escape closes the menu; focus that was inside the panel goes back to the menu button instead of being lost. */
function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && menuOpen.value) {
        const focusWasInMenu = menuPanel.value?.contains(document.activeElement) ?? false;

        closeMenu();

        if (focusWasInMenu) {
            menuToggle.value?.focus();
        }
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <ConfigProvider :dir="direction" :locale="app.locale">
        <Head :title="props.title ?? ''" />

        <div class="flex min-h-dvh flex-col bg-sand-50 text-ink-900 dark:bg-ink-950 dark:text-sand-50">
            <a
                href="#main"
                class="sr-only z-50 rounded-control bg-primary-700 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:start-4 focus:top-4"
            >
                {{ t('app.skip_to_content') }}
            </a>

            <header
                class="sticky top-0 z-40 border-b border-sand-200/80 bg-sand-50/90 backdrop-blur supports-[backdrop-filter]:bg-sand-50/75 dark:border-ink-800/80 dark:bg-ink-950/90 dark:supports-[backdrop-filter]:bg-ink-950/75"
            >
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <Link
                        :href="routes.home"
                        class="rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-600"
                    >
                        <AppLogo size="sm" with-name />
                        <span class="sr-only">{{ t('nav.home') }}</span>
                    </Link>

                    <nav :aria-label="t('nav.label')" class="hidden lg:block">
                        <ul class="flex items-center gap-1">
                            <li v-for="item in navigation" :key="item.key">
                                <span
                                    class="inline-flex cursor-default items-center rounded-full px-3 py-2 text-sm font-medium text-ink-600 dark:text-ink-300"
                                    aria-disabled="true"
                                    :title="t('app.coming_soon')"
                                >
                                    {{ item.label }}
                                </span>
                            </li>
                            <li>
                                <Link
                                    :href="routes.partnerApply"
                                    :aria-current="onPartnerApply ? 'page' : undefined"
                                    class="inline-flex items-center rounded-full px-3 py-2 text-sm font-semibold whitespace-nowrap text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 aria-[current=page]:bg-primary-50 dark:text-primary-300 dark:hover:bg-primary-950 dark:aria-[current=page]:bg-primary-950"
                                >
                                    {{ t('partners.nav.become_partner') }}
                                </Link>
                            </li>
                        </ul>
                    </nav>

                    <div class="flex items-center gap-2">
                        <LocaleSwitcher class="hidden sm:block" />
                        <ThemeToggle />

                        <div class="hidden items-center gap-2 md:flex">
                            <template v-if="user">
                                <Button :href="user.home_url" external size="sm">{{ t('nav.my_space') }}</Button>
                                <Button :href="routes.logout" method="post" variant="ghost" size="sm">
                                    <LogOut class="size-4 rtl:-scale-x-100" aria-hidden="true" />
                                    {{ t('nav.logout') }}
                                </Button>
                            </template>
                            <template v-else>
                                <Button :href="routes.login" variant="ghost" size="sm">{{ t('nav.login') }}</Button>
                                <Button :href="routes.register" size="sm">{{ t('nav.join') }}</Button>
                            </template>
                        </div>

                        <button
                            ref="menuToggle"
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-full border border-sand-200 bg-white/80 text-ink-800 hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 lg:hidden dark:border-ink-700 dark:bg-ink-900/80 dark:text-sand-100 dark:hover:bg-ink-800"
                            :aria-expanded="menuOpen"
                            :aria-controls="menuId"
                            :aria-label="menuOpen ? t('nav.close_menu') : t('nav.open_menu')"
                            @click="menuOpen = !menuOpen"
                        >
                            <X v-if="menuOpen" class="size-5" aria-hidden="true" />
                            <Menu v-else class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                </div>

                <div
                    v-show="menuOpen"
                    :id="menuId"
                    ref="menuPanel"
                    class="border-t border-sand-200 bg-sand-50 px-4 pt-3 pb-5 lg:hidden dark:border-ink-800 dark:bg-ink-950"
                >
                    <nav :aria-label="t('nav.label')">
                        <ul class="grid grid-cols-2 gap-1">
                            <li v-for="item in navigation" :key="item.key">
                                <span
                                    class="flex items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-sm text-ink-600 dark:text-ink-300"
                                    aria-disabled="true"
                                >
                                    {{ item.label }}
                                    <span
                                        class="rounded-full bg-sand-100 px-2 py-0.5 text-[0.7rem] text-ink-600 dark:bg-ink-800 dark:text-ink-300"
                                    >
                                        {{ t('app.coming_soon') }}
                                    </span>
                                </span>
                            </li>
                            <li>
                                <Link
                                    :href="routes.partnerApply"
                                    :aria-current="onPartnerApply ? 'page' : undefined"
                                    class="flex items-center rounded-lg px-3 py-2.5 text-sm font-semibold text-primary-700 hover:bg-primary-50 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:bg-primary-950"
                                    @click="closeMenu"
                                >
                                    {{ t('partners.nav.become_partner') }}
                                </Link>
                            </li>
                        </ul>
                    </nav>
                    <div class="mt-4 flex flex-col gap-3 md:hidden">
                        <LocaleSwitcher class="sm:hidden" />
                        <template v-if="user">
                            <Button :href="user.home_url" external block>{{ t('nav.my_space') }}</Button>
                            <Button :href="routes.logout" method="post" variant="outline" block @click="closeMenu">
                                {{ t('nav.logout') }}
                            </Button>
                        </template>
                        <template v-else>
                            <Button :href="routes.register" block @click="closeMenu">{{ t('nav.join') }}</Button>
                            <Button :href="routes.login" variant="outline" block @click="closeMenu">{{
                                t('nav.login')
                            }}</Button>
                        </template>
                    </div>
                </div>
            </header>

            <main id="main" class="flex-1">
                <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                    <FlashMessages />
                </div>
                <slot />
            </main>

            <footer class="border-t border-sand-200 bg-white dark:border-ink-800 dark:bg-ink-900">
                <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-3 lg:px-8">
                    <div class="flex flex-col gap-3">
                        <AppLogo size="md" with-name />
                        <p class="text-sm leading-relaxed text-ink-600 dark:text-ink-300">{{ t('footer.about') }}</p>
                        <p class="text-sm font-medium text-ink-800 dark:text-sand-100">{{ t('footer.partnership') }}</p>
                        <Link
                            :href="routes.partnerApply"
                            class="w-fit text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                        >
                            {{ t('partners.nav.become_partner') }}
                        </Link>
                    </div>
                    <nav :aria-label="t('footer.legal')" class="flex flex-col gap-2 text-sm">
                        <p class="font-semibold text-ink-900 dark:text-sand-50">{{ t('footer.legal') }}</p>
                        <Link
                            :href="routes.privacy"
                            class="w-fit text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                        >
                            {{ t('footer.privacy') }}
                        </Link>
                        <Link
                            :href="routes.terms"
                            class="w-fit text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                        >
                            {{ t('footer.terms') }}
                        </Link>
                    </nav>
                    <div class="flex flex-col gap-2 text-sm">
                        <p class="font-semibold text-ink-900 dark:text-sand-50">{{ t('footer.account') }}</p>
                        <template v-if="user">
                            <a
                                :href="user.home_url"
                                class="w-fit text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                            >
                                {{ t('nav.my_space') }}
                            </a>
                        </template>
                        <template v-else>
                            <Link
                                :href="routes.login"
                                class="w-fit text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                            >
                                {{ t('nav.login') }}
                            </Link>
                            <Link
                                :href="routes.register"
                                class="w-fit text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                            >
                                {{ t('nav.join') }}
                            </Link>
                        </template>
                    </div>
                </div>
                <div class="border-t border-sand-200 dark:border-ink-800">
                    <p class="mx-auto max-w-7xl px-4 py-4 text-xs text-ink-600 sm:px-6 lg:px-8 dark:text-ink-300">
                        {{ t('app.copyright', { year, name: app.name }) }}
                    </p>
                </div>
            </footer>
        </div>
    </ConfigProvider>
</template>
