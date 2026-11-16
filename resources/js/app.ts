import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, createSSRApp, h, type DefineComponent } from 'vue';
import { createAppI18n, isLocaleCode } from '@/i18n';
import type { SharedApp } from '@/types';

/**
 * Colour of the Inertia progress bar: the primary-600 token, which the root view redefines from BrandingSettings
 * (Inertia pastes it into an injected <style>, so a CSS variable works).
 */
const BRAND_PRIMARY = 'var(--color-primary-600)';

let appName = 'ASR';

/**
 * Keeps <html lang dir> in step with the locale of the current page: signing in can switch to the member's own
 * language without a full page load.
 */
function syncDocumentLocale(app: SharedApp): void {
    document.documentElement.lang = app.locale;
    document.documentElement.dir = app.direction;
}

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        const shared = props.initialPage.props.app;
        appName = shared.short_name || shared.name;

        const i18n = createAppI18n(shared.locale);

        // Hydrate server-rendered markup; mount from scratch when the SSR service did not render the page.
        const createVueApp = el.hasChildNodes() ? createSSRApp : createApp;

        createVueApp({ render: () => h(App, props) })
            .use(plugin)
            .use(i18n)
            .mount(el);

        router.on('navigate', (event) => {
            const app = event.detail.page.props.app as SharedApp;

            appName = app.short_name || app.name;
            syncDocumentLocale(app);

            if (isLocaleCode(app.locale) && i18n.global.locale.value !== app.locale) {
                i18n.global.locale.value = app.locale;
            }
        });
    },
    progress: {
        color: BRAND_PRIMARY,
        delay: 250,
        showSpinner: false,
    },
});
