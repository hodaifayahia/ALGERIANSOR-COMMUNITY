import { createInertiaApp } from '@inertiajs/vue3';
import createServer from '@inertiajs/vue3/server';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, h, type App as VueApp, type DefineComponent } from 'vue';
import { renderToString } from 'vue/server-renderer';
import { createAppI18n, isLocaleCode, loadLocaleMessages } from '@/i18n';
import type { SharedApp } from '@/types';

/**
 * Server-side rendering entry (`npm run build` → bootstrap/ssr/ssr.js, served by `php artisan inertia:start-ssr`).
 * Every request builds its own Vue app and vue-i18n instance: nothing is shared between visitors.
 *
 * The page is rendered here instead of through the `render` option of createInertiaApp: @inertiajs/vue3 2.3 passes
 * the asynchronous result of `render(app)` as the `innerHTML` of the root element, which Vue 3.5's server renderer
 * turns into the text "[object Promise]". The markup is the same as Inertia's own: the `<Head>` elements, and
 * `<div id="app" data-page="…">` around the rendered page.
 */
createServer(
    async (page) => {
        const shared = page.props.app as SharedApp | undefined;
        const appName = shared?.short_name || shared?.name || 'ASR';
        const rendered: { app?: VueApp; head: string[] } = { head: [] };
        // Only the request's locale is loaded (P3-K), before rendering.
        const locale = shared && isLocaleCode(shared.locale) ? shared.locale : 'ar';
        const messages = await loadLocaleMessages(locale);

        await createInertiaApp({
            page,
            progress: false,
            title: (title) => (title ? `${title} · ${appName}` : appName),
            resolve: (name) =>
                resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
            setup: ({ App, props, plugin }) => {
                rendered.app = createSSRApp({
                    render: () =>
                        h(App, {
                            ...props,
                            onHeadUpdate: (elements: string[]) => {
                                rendered.head = elements;
                            },
                        }),
                })
                    .use(plugin)
                    .use(createAppI18n(locale, { [locale]: messages }));
            },
        });

        if (!rendered.app) {
            throw new Error(`The page component [${page.component}] could not be set up for server-side rendering.`);
        }

        const html = await renderToString(rendered.app);
        const body = await renderToString(
            createSSRApp({
                render: () => h('div', { id: 'app', 'data-page': JSON.stringify(page), innerHTML: html }),
            }),
        );

        return { head: rendered.head, body };
    },
    { cluster: true },
);
