import type { SharedProps } from './index';

/**
 * Typed shared page props for usePage() and $page (Inertia v2 declaration merging).
 */
declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: SharedProps;
    }
}

export {};
