<script lang="ts">
import { ref } from 'vue';

/**
 * Dismissal of the mobile call-to-action bar lasts for the visit: module state survives Inertia visits (the layout
 * is mounted again on each page) but not a reload, and nothing is stored in the browser.
 */
const mobileBarDismissed = ref(false);
</script>

<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowUp,
    ChevronDown,
    Download,
    ExternalLink,
    FlaskConical,
    Globe,
    Languages,
    LogOut,
    Mail,
    Menu,
    Smartphone,
    X,
} from '@lucide/vue';
import { ConfigProvider } from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, useId, useTemplateRef } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/brand/AppLogo.vue';
import ConsentBanner, { openConsentSettings } from '@/components/consent/ConsentBanner.vue';
import FlashMessages from '@/components/FlashMessages.vue';
import Button from '@/components/ui/Button.vue';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import ThemeToggle from '@/components/ui/ThemeToggle.vue';
import { mirrorClass } from '@/composables/useDirection';
import { useLocale } from '@/composables/useLocale';
import { usePublicSite } from '@/composables/usePublicSite';
import { routes } from '@/lib/routes';
import { analyticsConsent, track } from '@/lib/tracking';
import { cn } from '@/lib/utils';
import type { SiteNavKey } from '@/types';

/**
 * Layout of every public page (Phase 3 contract §4.4, §10.1, §10.7, §10.8), built from the shared `site` prop:
 *
 * - demo ribbon in the showcase environments (`site.demo`);
 * - sticky header: logo, main navigation (`site.nav`, the three audience pages grouped under a "For you"
 *   disclosure, then the later-phase modules of `site.module_nav`), language switcher, appearance, sign-in and
 *   "Join now" (or "My space" and sign-out). Below `lg` the navigation moves into the panel of the menu button;
 *   from `md` the account actions stay in the header, so the panel does not repeat them;
 * - a dismissible language suggestion when the browser prefers another language (`site.suggested_locale`);
 * - footer: programme, partnership and university (its logo once uploaded, else its name as text), company
 *   facts from the CMS, site links, contact details and social links, the Android app, the language, legal links
 *   with the Law 18-07 section of the privacy notice and the cookie settings;
 * - sticky mobile call-to-action bar below `md` (hidden while the menu or the consent banner is open, dismissible
 *   for the rest of the visit, kept in memory only);
 * - the analytics consent banner (T6).
 */
const props = withDefaults(
    defineProps<{
        title?: string | null;
    }>(),
    {
        title: null,
    },
);

/** localStorage key of the dismissed language suggestion (listed on the cookies page). */
const LANGUAGE_SUGGESTION_STORAGE_KEY = 'asr_language_suggestion_dismissed';

const AUDIENCE_KEYS: readonly SiteNavKey[] = ['for_students', 'for_teachers', 'for_partners'];

const page = usePage();
const { t } = useI18n();
const { direction, locale, locales } = useLocale();
const { site } = usePublicSite();
const menuId = useId();

const app = computed(() => page.props.app);
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);
const year = new Date().getFullYear();

const menuOpen = ref(false);
const menuToggle = useTemplateRef<HTMLButtonElement>('menuToggle');
const menuPanel = useTemplateRef<HTMLDivElement>('menuPanel');

const forYouOpen = ref(false);
const forYouRoot = useTemplateRef<HTMLLIElement>('forYouRoot');
const forYouToggle = useTemplateRef<HTMLButtonElement>('forYouToggle');

const suggestionDismissed = ref(false);
const consentDecidedHere = ref(false);

/** The path of a URL (absolute or site-relative), without query, hash or trailing slash. */
function pathOf(url: string): string {
    const path = url
        .replace(/^[a-z][a-z\d+.-]*:\/\/[^/]+/i, '')
        .split(/[?#]/)[0]
        .replace(/\/+$/, '');

    return path === '' ? '/' : path;
}

const currentPath = computed(() => pathOf(page.url));

function isCurrent(url: string): boolean {
    return pathOf(url) === currentPath.value;
}

const isAudience = (key: SiteNavKey): boolean => AUDIENCE_KEYS.includes(key);

/** Header entries before and after the "For you" group, in the order of `site.nav`. */
const firstAudienceIndex = computed(() => {
    const index = site.value.nav.findIndex((item) => isAudience(item.key));

    return index === -1 ? site.value.nav.length : index;
});
const navBefore = computed(() =>
    site.value.nav.slice(0, firstAudienceIndex.value).filter((item) => !isAudience(item.key)),
);
const navAfter = computed(() => site.value.nav.slice(firstAudienceIndex.value).filter((item) => !isAudience(item.key)));
const audienceNav = computed(() => site.value.nav.filter((item) => isAudience(item.key)));
const audienceIsCurrent = computed(() => audienceNav.value.some((item) => isCurrent(item.url)));

/** Later-phase modules (Initiatives, Events…): only those the server lists as available (none in Phase 3). */
const moduleNav = computed(() => site.value.module_nav);

const footerLinks = computed(() => [
    { key: 'about', url: site.value.urls.about },
    { key: 'for_students', url: site.value.urls.for_students },
    { key: 'for_teachers', url: site.value.urls.for_teachers },
    { key: 'for_partners', url: site.value.urls.for_partners },
    { key: 'impact', url: site.value.urls.impact },
    { key: 'media_kit', url: site.value.urls.media_kit },
    { key: 'contact', url: site.value.urls.contact },
    { key: 'help', url: site.value.urls.help },
]);

const university = computed(() => site.value.company.university);
const footerAbout = computed(() => site.value.footer.about ?? t('footer.about'));
const footerPartnership = computed(() => site.value.footer.partnership ?? t('footer.partnership'));
const appAvailable = computed(() => site.value.app.status === 'available' && site.value.app.download_url !== null);
const appHref = computed(() => (appAvailable.value ? (site.value.app.download_url as string) : site.value.urls.app));
const contact = computed(() => site.value.contact);
const hasContact = computed(() =>
    Boolean(contact.value.email || contact.value.phone || contact.value.address || contact.value.map_url),
);

const suggestedLocale = computed(() => {
    const code = site.value.suggested_locale;

    return code === null || code === locale.value
        ? null
        : (locales.value.find((option) => option.code === code) ?? null);
});
const showSuggestion = computed(() => suggestedLocale.value !== null && !suggestionDismissed.value);

/** The consent banner (T6) is shown while analytics is on and the visitor has not chosen yet (GPC/DNT = refusal). */
const consentPending = computed(
    () => site.value.analytics.enabled && site.value.analytics.consent === 'unset' && !consentDecidedHere.value,
);
const showMobileBar = computed(() => !mobileBarDismissed.value && !menuOpen.value && !consentPending.value);

function telHref(phone: string): string {
    return `tel:${phone.replace(/[^+\d]/g, '')}`;
}

function closeMenu(): void {
    menuOpen.value = false;
}

function closeForYou(returnFocus = false): void {
    forYouOpen.value = false;

    if (returnFocus) {
        forYouToggle.value?.focus();
    }
}

/** Escape closes the open menu or disclosure; focus that was inside it goes back to its button instead of being lost. */
function onKeydown(event: KeyboardEvent): void {
    if (event.key !== 'Escape') {
        return;
    }

    if (forYouOpen.value) {
        closeForYou(forYouRoot.value?.contains(document.activeElement) ?? false);
    }

    if (menuOpen.value) {
        const focusWasInMenu = menuPanel.value?.contains(document.activeElement) ?? false;

        closeMenu();

        if (focusWasInMenu) {
            menuToggle.value?.focus();
        }
    }
}

/** The "For you" disclosure closes when focus leaves it (WAI-ARIA disclosure navigation). */
function onForYouFocusOut(event: FocusEvent): void {
    const next = event.relatedTarget as Node | null;

    if (next !== null && !(forYouRoot.value?.contains(next) ?? false)) {
        closeForYou();
    }
}

function onDocumentClick(event: MouseEvent): void {
    if (forYouOpen.value && !(forYouRoot.value?.contains(event.target as Node) ?? false)) {
        closeForYou();
    }

    // The consent banner writes its cookie in its own click handler, which runs before this one.
    if (consentPending.value) {
        consentDecidedHere.value = analyticsConsent() !== 'unset';
    }
}

function dismissSuggestion(): void {
    suggestionDismissed.value = true;

    try {
        window.localStorage.setItem(LANGUAGE_SUGGESTION_STORAGE_KEY, site.value.suggested_locale ?? '');
    } catch {
        // Storage can be unavailable (private mode): the suggestion then stays hidden for this page only.
    }
}

function onAppClick(placement: string): void {
    track('cta_download_app', { placement });
}

let stopNavigateListener: (() => void) | null = null;

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
    document.addEventListener('click', onDocumentClick);
    stopNavigateListener = router.on('navigate', () => {
        closeMenu();
        closeForYou();
    });

    try {
        const dismissed = window.localStorage.getItem(LANGUAGE_SUGGESTION_STORAGE_KEY);

        suggestionDismissed.value = dismissed !== null && dismissed === site.value.suggested_locale;
    } catch {
        suggestionDismissed.value = false;
    }

    consentDecidedHere.value = analyticsConsent() !== 'unset';
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    document.removeEventListener('click', onDocumentClick);
    stopNavigateListener?.();
});
</script>

<template>
    <ConfigProvider :dir="direction" :locale="app.locale">
        <Head :title="props.title ?? ''" />

        <div
            id="top"
            :class="
                cn(
                    'flex min-h-dvh flex-col bg-sand-50 text-ink-900 dark:bg-ink-950 dark:text-sand-50',
                    showMobileBar ? 'pb-20 md:pb-0' : '',
                )
            "
        >
            <a
                href="#main"
                class="sr-only z-50 rounded-control bg-primary-700 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:start-4 focus:top-4"
            >
                {{ t('app.skip_to_content') }}
            </a>

            <div
                v-if="site.demo"
                class="bg-accent-100 text-accent-950 dark:bg-accent-950 dark:text-accent-100"
                data-demo-ribbon
            >
                <p
                    class="mx-auto flex max-w-7xl items-center justify-center gap-2 px-4 py-1.5 text-center text-xs font-medium sm:px-6 lg:px-8"
                >
                    <FlaskConical class="size-4 shrink-0" aria-hidden="true" />
                    {{ t('site.demo_ribbon') }}
                </p>
            </div>

            <header
                class="sticky top-0 z-40 border-b border-sand-200/80 bg-sand-50/90 backdrop-blur supports-[backdrop-filter]:bg-sand-50/75 dark:border-ink-800/80 dark:bg-ink-950/90 dark:supports-[backdrop-filter]:bg-ink-950/75"
            >
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                    <Link
                        :href="site.urls.home"
                        class="shrink-0 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-600"
                    >
                        <AppLogo size="sm" with-name />
                        <span class="sr-only">{{ t('nav.home') }}</span>
                    </Link>

                    <nav :aria-label="t('nav.label')" class="hidden lg:block">
                        <ul class="flex items-center gap-0.5">
                            <li v-for="item in navBefore" :key="item.key">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="inline-flex items-center rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap text-ink-700 hover:bg-sand-100 hover:text-ink-900 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-200 dark:hover:bg-ink-800 dark:hover:text-sand-50 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                >
                                    {{ t(`nav.${item.key}`) }}
                                </Link>
                            </li>
                            <li
                                v-if="audienceNav.length > 0"
                                ref="forYouRoot"
                                class="relative"
                                @focusout="onForYouFocusOut"
                            >
                                <button
                                    ref="forYouToggle"
                                    type="button"
                                    aria-controls="site-for-you-menu"
                                    :aria-expanded="forYouOpen"
                                    :class="
                                        cn(
                                            'inline-flex items-center gap-1 rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap text-ink-700 hover:bg-sand-100 hover:text-ink-900 dark:text-sand-200 dark:hover:bg-ink-800 dark:hover:text-sand-50',
                                            audienceIsCurrent
                                                ? 'bg-primary-50 text-primary-800 dark:bg-primary-950 dark:text-primary-200'
                                                : '',
                                        )
                                    "
                                    @click="forYouOpen = !forYouOpen"
                                >
                                    {{ t('nav.for_you') }}
                                    <ChevronDown
                                        :class="cn('size-4 transition-transform', forYouOpen ? 'rotate-180' : '')"
                                        aria-hidden="true"
                                    />
                                </button>
                                <ul
                                    v-show="forYouOpen"
                                    id="site-for-you-menu"
                                    class="absolute start-0 top-full z-50 mt-2 flex w-60 flex-col gap-0.5 rounded-card border border-sand-200 bg-white p-2 shadow-card dark:border-ink-700 dark:bg-ink-900"
                                >
                                    <li v-for="item in audienceNav" :key="item.key">
                                        <Link
                                            :href="item.url"
                                            :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                            class="flex rounded-lg px-3 py-2.5 text-sm font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                            @click="closeForYou()"
                                        >
                                            {{ t(`nav.${item.key}`) }}
                                        </Link>
                                    </li>
                                </ul>
                            </li>
                            <li v-for="item in navAfter" :key="item.key">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="inline-flex items-center rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap text-ink-700 hover:bg-sand-100 hover:text-ink-900 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-200 dark:hover:bg-ink-800 dark:hover:text-sand-50 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                >
                                    {{ t(`nav.${item.key}`) }}
                                </Link>
                            </li>
                            <li v-for="item in moduleNav" :key="`module-${item.key}`">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="inline-flex items-center rounded-full px-3 py-2 text-sm font-medium whitespace-nowrap text-ink-700 hover:bg-sand-100 hover:text-ink-900 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-200 dark:hover:bg-ink-800 dark:hover:text-sand-50 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                >
                                    {{ t(`nav.modules.${item.key}`) }}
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
                                    <LogOut :class="cn('size-4', mirrorClass)" aria-hidden="true" />
                                    {{ t('nav.logout') }}
                                </Button>
                            </template>
                            <template v-else>
                                <Button :href="routes.login" variant="ghost" size="sm">{{ t('nav.login') }}</Button>
                                <Button
                                    :href="routes.register"
                                    size="sm"
                                    @click="track('cta_join', { placement: 'header' })"
                                >
                                    {{ t('nav.join') }}
                                </Button>
                            </template>
                        </div>

                        <button
                            ref="menuToggle"
                            type="button"
                            class="inline-flex size-10 items-center justify-center rounded-full border border-sand-200 bg-white/80 text-ink-800 hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-primary-600 lg:hidden dark:border-ink-700 dark:bg-ink-900/80 dark:text-sand-100 dark:hover:bg-ink-800"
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
                    class="max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t border-sand-200 bg-sand-50 px-4 pt-3 pb-5 lg:hidden dark:border-ink-800 dark:bg-ink-950"
                >
                    <nav :aria-label="t('nav.label')">
                        <ul class="flex flex-col gap-1">
                            <li v-for="item in navBefore" :key="item.key">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="flex rounded-lg px-3 py-2.5 text-base font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                    @click="closeMenu"
                                >
                                    {{ t(`nav.${item.key}`) }}
                                </Link>
                            </li>
                            <li v-if="audienceNav.length > 0" class="flex flex-col gap-1 py-1">
                                <p class="px-3 pt-2 text-xs font-semibold text-ink-600 dark:text-ink-300">
                                    {{ t('nav.for_you') }}
                                </p>
                                <ul class="grid grid-cols-1 gap-1 sm:grid-cols-3">
                                    <li v-for="item in audienceNav" :key="item.key">
                                        <Link
                                            :href="item.url"
                                            :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                            class="flex rounded-lg border border-sand-200 bg-white px-3 py-2.5 text-base font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:border-primary-300 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:border-ink-800 dark:bg-ink-900 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:border-primary-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                            @click="closeMenu"
                                        >
                                            {{ t(`nav.${item.key}`) }}
                                        </Link>
                                    </li>
                                </ul>
                            </li>
                            <li v-for="item in navAfter" :key="item.key">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="flex rounded-lg px-3 py-2.5 text-base font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                    @click="closeMenu"
                                >
                                    {{ t(`nav.${item.key}`) }}
                                </Link>
                            </li>
                            <li v-for="item in moduleNav" :key="`module-${item.key}`">
                                <Link
                                    :href="item.url"
                                    :aria-current="isCurrent(item.url) ? 'page' : undefined"
                                    class="flex rounded-lg px-3 py-2.5 text-base font-medium text-ink-800 hover:bg-sand-100 aria-[current=page]:bg-primary-50 aria-[current=page]:text-primary-800 dark:text-sand-100 dark:hover:bg-ink-800 dark:aria-[current=page]:bg-primary-950 dark:aria-[current=page]:text-primary-200"
                                    @click="closeMenu"
                                >
                                    {{ t(`nav.modules.${item.key}`) }}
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
                            <Button
                                :href="routes.register"
                                block
                                @click="
                                    track('cta_join', { placement: 'header' });
                                    closeMenu();
                                "
                            >
                                {{ t('nav.join') }}
                            </Button>
                            <Button :href="routes.login" variant="outline" block @click="closeMenu">
                                {{ t('nav.login') }}
                            </Button>
                        </template>
                    </div>
                </div>
            </header>

            <aside
                v-if="showSuggestion && suggestedLocale"
                :aria-label="t('site.language_suggestion.label')"
                class="border-b border-primary-100 bg-primary-50 text-primary-950 dark:border-primary-900 dark:bg-primary-950 dark:text-primary-50"
            >
                <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2 text-sm sm:px-6 lg:px-8">
                    <Languages class="size-4 shrink-0" aria-hidden="true" />
                    <p class="flex flex-1 flex-wrap items-center gap-x-2 gap-y-1">
                        <span>{{ t('site.language_suggestion.text') }}</span>
                        <a
                            :href="suggestedLocale.url"
                            :lang="suggestedLocale.code"
                            :hreflang="suggestedLocale.code"
                            :dir="suggestedLocale.direction"
                            class="font-semibold underline underline-offset-4"
                        >
                            {{ suggestedLocale.native_name }}
                        </a>
                    </p>
                    <button
                        type="button"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full hover:bg-primary-100 dark:hover:bg-primary-900"
                        :aria-label="t('site.language_suggestion.dismiss')"
                        @click="dismissSuggestion"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </button>
                </div>
            </aside>

            <main id="main" tabindex="-1" class="flex-1 focus:outline-none">
                <div v-if="flash.success || flash.error" class="mx-auto max-w-7xl px-4 pt-6 sm:px-6 lg:px-8">
                    <FlashMessages />
                </div>
                <slot />
            </main>

            <footer class="border-t border-sand-200 bg-white dark:border-ink-800 dark:bg-ink-900">
                <div class="mx-auto grid max-w-7xl gap-10 px-4 py-12 sm:grid-cols-2 sm:px-6 lg:grid-cols-12 lg:px-8">
                    <div class="flex flex-col gap-4 sm:col-span-2 lg:col-span-4">
                        <Link :href="site.urls.home" class="w-fit rounded-xl">
                            <AppLogo size="md" with-name />
                            <span class="sr-only">{{ t('nav.home') }}</span>
                        </Link>
                        <p class="text-sm leading-relaxed text-ink-600 dark:text-ink-300">{{ footerAbout }}</p>
                        <p class="text-sm font-medium text-ink-800 dark:text-sand-100">{{ footerPartnership }}</p>

                        <div v-if="university.name" class="flex flex-col gap-2">
                            <p class="text-xs font-semibold text-ink-600 dark:text-ink-300">
                                {{ t('footer.university') }}
                            </p>
                            <component
                                :is="university.url ? 'a' : 'span'"
                                :href="university.url ?? undefined"
                                :target="university.url ? '_blank' : undefined"
                                :rel="university.url ? 'noopener noreferrer' : undefined"
                                class="inline-flex w-fit items-center gap-3 text-sm font-semibold text-ink-900 dark:text-sand-50"
                                :class="university.url ? 'underline-offset-4 hover:underline' : ''"
                            >
                                <span v-if="university.logo" class="rounded-lg dark:bg-white dark:p-1">
                                    <img
                                        :src="university.logo"
                                        :alt="university.name"
                                        class="h-12 w-auto"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                </span>
                                <span v-else>{{ university.name }}</span>
                                <span v-if="university.url" class="sr-only">{{ t('app.new_tab') }}</span>
                            </component>
                        </div>

                        <p
                            v-if="site.company.name || site.company.legal_form || site.company.registration_number"
                            class="flex flex-wrap gap-x-2 text-xs text-ink-600 dark:text-ink-300"
                        >
                            <span v-if="site.company.name" class="font-semibold">{{ site.company.name }}</span>
                            <span v-if="site.company.legal_form">{{ site.company.legal_form }}</span>
                            <span v-if="site.company.registration_number">
                                {{ t('footer.registration', { number: site.company.registration_number }) }}
                            </span>
                        </p>

                        <Link
                            :href="`${site.urls.for_partners}#apply`"
                            class="w-fit text-sm font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                            @click="track('cta_become_partner', { placement: 'footer' })"
                        >
                            {{ t('footer.become_partner') }}
                        </Link>
                    </div>

                    <nav :aria-label="t('footer.columns.platform')" class="flex flex-col gap-3 lg:col-span-2">
                        <h2 class="text-sm font-semibold text-ink-900 dark:text-sand-50">
                            {{ t('footer.columns.platform') }}
                        </h2>
                        <ul class="flex flex-col gap-2 text-sm">
                            <li v-for="link in footerLinks" :key="link.key">
                                <Link
                                    :href="link.url"
                                    class="text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                                >
                                    {{ t(`footer.links.${link.key}`) }}
                                </Link>
                            </li>
                            <li v-for="item in moduleNav" :key="`module-${item.key}`">
                                <Link
                                    :href="item.url"
                                    class="text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                                >
                                    {{ t(`nav.modules.${item.key}`) }}
                                </Link>
                            </li>
                        </ul>
                    </nav>

                    <div class="flex flex-col gap-5 lg:col-span-3">
                        <div v-if="hasContact" class="flex flex-col gap-3">
                            <h2 class="text-sm font-semibold text-ink-900 dark:text-sand-50">
                                {{ t('footer.columns.contact') }}
                            </h2>
                            <address class="flex flex-col gap-2 text-sm text-ink-700 not-italic dark:text-sand-200">
                                <p v-if="contact.email">
                                    <span class="sr-only">{{ t('footer.contact.email') }}: </span>
                                    <a
                                        :href="`mailto:${contact.email}`"
                                        dir="ltr"
                                        class="underline-offset-4 hover:underline"
                                    >
                                        {{ contact.email }}
                                    </a>
                                </p>
                                <p v-if="contact.phone">
                                    <span class="sr-only">{{ t('footer.contact.phone') }}: </span>
                                    <a
                                        :href="telHref(contact.phone)"
                                        dir="ltr"
                                        class="underline-offset-4 hover:underline"
                                    >
                                        {{ contact.phone }}
                                    </a>
                                </p>
                                <p v-if="contact.address">
                                    <span class="sr-only">{{ t('footer.contact.address') }}: </span>
                                    {{ contact.address }}
                                </p>
                                <p v-if="contact.map_url">
                                    <a
                                        :href="contact.map_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1.5 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                                    >
                                        {{ t('footer.contact.map') }}
                                        <ExternalLink :class="cn('size-4', mirrorClass)" aria-hidden="true" />
                                        <span class="sr-only">{{ t('app.new_tab') }}</span>
                                    </a>
                                </p>
                            </address>
                        </div>

                        <div v-if="site.social.length > 0" class="flex flex-col gap-3">
                            <h2 class="text-sm font-semibold text-ink-900 dark:text-sand-50">
                                {{ t('footer.social.heading') }}
                            </h2>
                            <ul class="flex flex-wrap gap-2">
                                <li v-for="item in site.social" :key="item.network">
                                    <a
                                        :href="item.url"
                                        :target="item.network === 'email' ? undefined : '_blank'"
                                        :rel="item.network === 'email' ? undefined : 'noopener noreferrer'"
                                        :aria-label="
                                            t('footer.social.follow_on', {
                                                network: t(`footer.social.networks.${item.network}`),
                                            })
                                        "
                                        class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-sand-200 px-3 text-sm font-medium text-ink-800 hover:bg-sand-100 dark:border-ink-700 dark:text-sand-100 dark:hover:bg-ink-800"
                                    >
                                        <Mail v-if="item.network === 'email'" class="size-4" aria-hidden="true" />
                                        <Globe v-else class="size-4" aria-hidden="true" />
                                        {{ t(`footer.social.networks.${item.network}`) }}
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="flex flex-col gap-5 lg:col-span-3">
                        <div class="flex flex-col gap-3">
                            <h2 class="text-sm font-semibold text-ink-900 dark:text-sand-50">
                                {{ t('footer.columns.app') }}
                            </h2>
                            <div class="flex flex-col gap-2 text-sm">
                                <template v-if="appAvailable">
                                    <a
                                        :href="appHref"
                                        class="inline-flex w-fit items-center gap-2 font-semibold text-primary-700 underline-offset-4 hover:underline dark:text-primary-300"
                                        @click="onAppClick('footer')"
                                    >
                                        <Download class="size-4" aria-hidden="true" />
                                        {{ t('footer.app_download') }}
                                    </a>
                                    <p v-if="site.app.version" class="text-xs text-ink-600 dark:text-ink-300">
                                        {{ t('footer.app_version', { version: site.app.version }) }}
                                    </p>
                                </template>
                                <Link
                                    v-else
                                    :href="site.urls.app"
                                    class="inline-flex w-fit flex-wrap items-center gap-2 text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                                >
                                    <Smartphone class="size-4" aria-hidden="true" />
                                    {{ t('footer.links.app') }}
                                    <span
                                        class="rounded-full bg-sand-100 px-2 py-0.5 text-xs font-medium text-ink-700 dark:bg-ink-800 dark:text-sand-200"
                                    >
                                        {{ t('ui.coming_soon') }}
                                    </span>
                                </Link>
                                <a
                                    v-if="site.app.play_store_url"
                                    :href="site.app.play_store_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex w-fit items-center gap-1.5 text-ink-700 underline-offset-4 hover:underline dark:text-sand-200"
                                    @click="onAppClick('footer')"
                                >
                                    {{ t('footer.play_store') }}
                                    <ExternalLink :class="cn('size-4', mirrorClass)" aria-hidden="true" />
                                    <span class="sr-only">{{ t('app.new_tab') }}</span>
                                </a>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3">
                            <h2 class="text-sm font-semibold text-ink-900 dark:text-sand-50">
                                {{ t('footer.language') }}
                            </h2>
                            <LocaleSwitcher class="w-fit" />
                        </div>
                    </div>
                </div>

                <div class="border-t border-sand-200 dark:border-ink-800">
                    <div
                        class="mx-auto flex max-w-7xl flex-col gap-4 px-4 py-5 text-xs text-ink-600 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 dark:text-ink-300"
                    >
                        <nav :aria-label="t('footer.legal')">
                            <ul class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <li>
                                    <Link :href="site.urls.privacy" class="underline-offset-4 hover:underline">
                                        {{ t('footer.privacy') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link
                                        :href="`${site.urls.privacy}#law-18-07`"
                                        class="underline-offset-4 hover:underline"
                                    >
                                        {{ t('footer.data_protection') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="site.urls.terms" class="underline-offset-4 hover:underline">
                                        {{ t('footer.terms') }}
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="site.urls.cookies" class="underline-offset-4 hover:underline">
                                        {{ t('footer.cookies') }}
                                    </Link>
                                </li>
                                <li v-if="site.analytics.enabled">
                                    <button
                                        type="button"
                                        class="min-h-6 underline-offset-4 hover:underline"
                                        @click="openConsentSettings()"
                                    >
                                        {{ t('footer.cookie_settings') }}
                                    </button>
                                </li>
                            </ul>
                        </nav>
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <p>{{ t('app.copyright', { year, name: app.name }) }}</p>
                            <a
                                href="#top"
                                class="inline-flex min-h-6 items-center gap-1 font-medium underline-offset-4 hover:underline"
                            >
                                <ArrowUp class="size-3.5" aria-hidden="true" />
                                {{ t('footer.back_to_top') }}
                            </a>
                        </div>
                    </div>
                </div>
            </footer>

            <nav
                v-if="showMobileBar"
                :aria-label="t('site.mobile_bar.label')"
                class="fixed inset-x-0 bottom-0 z-30 border-t border-sand-200 bg-white/95 px-3 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] shadow-card backdrop-blur md:hidden dark:border-ink-800 dark:bg-ink-900/95"
            >
                <div class="mx-auto flex max-w-md items-center gap-2">
                    <Button
                        v-if="!user"
                        :href="routes.register"
                        class="flex-1"
                        @click="track('cta_join', { placement: 'mobile_bar' })"
                    >
                        {{ t('site.mobile_bar.join') }}
                    </Button>
                    <Button
                        :href="appHref"
                        :external="appAvailable"
                        variant="outline"
                        class="flex-1"
                        @click="onAppClick('mobile_bar')"
                    >
                        <Smartphone class="size-4" aria-hidden="true" />
                        {{ t('site.mobile_bar.download') }}
                    </Button>
                    <button
                        type="button"
                        class="inline-flex size-11 shrink-0 items-center justify-center rounded-full text-ink-600 hover:bg-sand-100 dark:text-ink-300 dark:hover:bg-ink-800"
                        :aria-label="t('site.mobile_bar.dismiss')"
                        @click="mobileBarDismissed = true"
                    >
                        <X class="size-5" aria-hidden="true" />
                    </button>
                </div>
            </nav>

            <ConsentBanner />
        </div>
    </ConfigProvider>
</template>
