import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { SharedSite, SiteModuleKey, SiteUrlKey } from '@/types';

/**
 * Typed accessors of the shared `site` prop (contract §4.4, §10.1): localized URLs, app availability, feature flags
 * and module availability.
 */
export function usePublicSite() {
    const page = usePage();

    const site = computed<SharedSite>(() => page.props.site);
    const urls = computed<Record<SiteUrlKey, string>>(() => site.value.urls);
    const isAppAvailable = computed<boolean>(() => site.value.app.status === 'available');
    const isDemo = computed<boolean>(() => site.value.demo);

    function url(key: SiteUrlKey): string {
        return urls.value[key];
    }

    /** Whether a FeatureSettings flag is on (unknown features are off). */
    function feature(name: string): boolean {
        return site.value.features[name] === true;
    }

    /** Whether a later-phase module is available on the public site (none in Phase 3). */
    function module(name: SiteModuleKey | string): boolean {
        return site.value.modules[name] === true;
    }

    return { site, urls, url, isAppAvailable, isDemo, feature, module };
}
