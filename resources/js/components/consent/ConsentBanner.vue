<script lang="ts">
import { ref } from 'vue';

// Browser-only state: set by the footer's "Cookie settings" link (never during SSR).
const settingsRequested = ref(false);

/**
 * Re-opens the consent banner from the footer's "Cookie settings" link (contract §7.3).
 */
export function openConsentSettings(): void {
    settingsRequested.value = true;
}
</script>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import Button from '@/components/ui/Button.vue';
import { usePublicSite } from '@/composables/usePublicSite';
import { analyticsConsent, browserRefusesTracking, CONSENT_CHANGED_EVENT, setAnalyticsConsent } from '@/lib/tracking';
import type { AnalyticsConsentValue } from '@/types';

/**
 * Analytics consent banner (contract §7.3, ADR P3-H), mounted by the public layout.
 *
 * Shown, after hydration only, while analytics is on and the visitor has not chosen yet; never on its own when the
 * browser sends Global Privacy Control or Do Not Track (that is a refusal). A fixed bottom sheet (no layout shift)
 * with equal-weight "Accept" and "Refuse" buttons and a link to the cookies page; focus is not trapped, so the page
 * keeps room for the open sheet (see applyInset()). The footer can re-open it to change the choice
 * (openConsentSettings()).
 */
const { t } = useI18n();
const { site, url } = usePublicSite();

const mounted = ref(false);
const choice = ref<AnalyticsConsentValue>('unset');
const refuses = ref(false);
const root = useTemplateRef<HTMLElement>('root');
const heading = useTemplateRef<HTMLElement>('heading');

let insetObserver: ResizeObserver | null = null;
let insetApplied = false;

const enabled = computed(() => site.value?.analytics?.enabled === true);
const open = computed(
    () => mounted.value && enabled.value && (settingsRequested.value || (choice.value === 'unset' && !refuses.value)),
);

function syncChoice(): void {
    choice.value = analyticsConsent();
}

function choose(value: 'granted' | 'denied'): void {
    setAnalyticsConsent(value);
    choice.value = value;
    settingsRequested.value = false;
}

function close(): void {
    settingsRequested.value = false;
}

/**
 * Keeps room for the open sheet, which stays on screen until the visitor chooses (WCAG 2.2 SC 2.4.11 Focus Not
 * Obscured): its height becomes the bottom scroll padding of <html>, so keyboard focus and anchor targets stop above
 * it, and a bottom padding of <body>, after every in-flow box, so the end of the page (the footer's legal links,
 * "back to top") can be scrolled clear of it while nothing already in view moves. Browser only (never during SSR).
 */
function applyInset(element: HTMLElement): void {
    const inset = `${element.offsetHeight}px`;

    document.documentElement.style.setProperty('scroll-padding-bottom', inset);
    document.body.style.setProperty('padding-bottom', inset);
    insetApplied = true;
}

/** Gives the page its own bottom spacing back (the stylesheet values apply again). */
function releaseInset(): void {
    insetObserver?.disconnect();
    insetObserver = null;

    if (insetApplied) {
        document.documentElement.style.removeProperty('scroll-padding-bottom');
        document.body.style.removeProperty('padding-bottom');
        insetApplied = false;
    }
}

/** The sheet's height follows its text, the viewport width and the zoom: a ResizeObserver keeps the room in step. */
watch(
    root,
    (element) => {
        releaseInset();

        if (!element) {
            return;
        }

        applyInset(element);

        if (typeof ResizeObserver !== 'undefined') {
            insetObserver = new ResizeObserver(() => applyInset(element));
            insetObserver.observe(element);
        }
    },
    { flush: 'post' },
);

watch(settingsRequested, async (requested) => {
    if (requested) {
        await nextTick();
        heading.value?.focus();
    }
});

onMounted(() => {
    refuses.value = browserRefusesTracking();
    syncChoice();
    mounted.value = true;
    window.addEventListener(CONSENT_CHANGED_EVENT, syncChoice);
});

onBeforeUnmount(() => {
    window.removeEventListener(CONSENT_CHANGED_EVENT, syncChoice);
    releaseInset();
});
</script>

<template>
    <div
        v-if="open"
        ref="root"
        role="region"
        aria-labelledby="consent-banner-heading"
        class="fixed inset-x-0 bottom-0 z-50 max-h-dvh overflow-y-auto overscroll-contain p-3 sm:p-4"
        data-consent-banner
    >
        <div
            class="mx-auto flex max-w-3xl flex-col gap-4 rounded-2xl border border-sand-200 bg-white p-5 text-ink-800 shadow-lg sm:p-6 dark:border-ink-700 dark:bg-ink-900 dark:text-sand-100"
        >
            <div class="flex items-start justify-between gap-4">
                <h2
                    id="consent-banner-heading"
                    ref="heading"
                    tabindex="-1"
                    class="text-base font-bold text-ink-900 outline-none dark:text-sand-50"
                >
                    {{ t('consent.banner.heading') }}
                </h2>
                <button
                    v-if="settingsRequested"
                    type="button"
                    class="-m-2 inline-flex size-10 shrink-0 items-center justify-center rounded-control text-ink-600 hover:bg-sand-100 focus-visible:outline-2 focus-visible:outline-primary-600 dark:text-ink-300 dark:hover:bg-ink-800"
                    :aria-label="t('consent.banner.close')"
                    @click="close"
                >
                    <X class="size-5" aria-hidden="true" />
                </button>
            </div>

            <template v-if="refuses">
                <p class="text-sm leading-relaxed">{{ t('consent.banner.browser_refuses') }}</p>
            </template>
            <template v-else>
                <p class="text-sm leading-relaxed">{{ t('consent.banner.text') }}</p>
                <p v-if="settingsRequested && choice !== 'unset'" class="text-sm font-semibold" aria-live="polite">
                    {{
                        choice === 'granted' ? t('consent.banner.current_granted') : t('consent.banner.current_denied')
                    }}
                </p>
            </template>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <Link
                    :href="url('cookies')"
                    class="text-sm font-semibold text-primary-700 underline underline-offset-4 dark:text-primary-300"
                >
                    {{ t('consent.banner.learn_more') }}
                </Link>
                <div v-if="!refuses" class="grid grid-cols-2 gap-3 sm:flex">
                    <Button variant="outline" class="sm:min-w-32" @click="choose('denied')">
                        {{ t('consent.banner.refuse') }}
                    </Button>
                    <Button variant="outline" class="sm:min-w-32" @click="choose('granted')">
                        {{ t('consent.banner.accept') }}
                    </Button>
                </div>
                <Button v-else variant="outline" @click="close">{{ t('consent.banner.close') }}</Button>
            </div>
        </div>
    </div>
</template>
