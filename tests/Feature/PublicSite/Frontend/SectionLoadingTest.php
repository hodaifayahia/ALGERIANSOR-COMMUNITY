<?php

/*
 * Section components of the public pages (resources/js/pages/public/Page.vue, bug QA-007): every section is loaded
 * lazily through one glob, except FallbackSection, which is imported statically and therefore must be left out of the
 * glob (Vite otherwise warns INEFFECTIVE_DYNAMIC_IMPORT and cannot split the chunk).
 */

it('keeps the statically imported FallbackSection out of the lazy section glob', function (): void {
    $page = (string) file_get_contents(resource_path('js/pages/public/Page.vue'));

    expect($page)
        ->toContain("import FallbackSection from '@/components/sections/FallbackSection.vue';")
        ->toMatch("#import\.meta\.glob<[^>]+>\(\s*\[\s*'\.\./\.\./components/sections/\*Section\.vue',\s*'!\.\./\.\./components/sections/FallbackSection\.vue',?\s*\]#");
});
