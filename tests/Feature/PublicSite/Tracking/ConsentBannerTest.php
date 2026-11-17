<?php

/*
 * Analytics consent banner (contract §7.3, §10.7): a fixed bottom sheet that stays on screen until the visitor
 * chooses, with focus not trapped. There is no browser test runner, so these tests check the component source:
 * while open, the page keeps room for the sheet (WCAG 2.2 SC 2.4.11 Focus Not Obscured) without moving anything.
 */

function consentBannerSource(): string
{
    return (string) file_get_contents(resource_path('js/components/consent/ConsentBanner.vue'));
}

it('measures the open sheet and follows its height', function (): void {
    $source = consentBannerSource();

    expect($source)->toMatch('/<div\s+v-if="open"\s+ref="root"[^>]*class="fixed inset-x-0 bottom-0 /')
        ->toContain("const root = useTemplateRef<HTMLElement>('root');")
        ->toMatch('/watch\(\s*root,\s*\(element\) => \{.*?\},\s*\{ flush: \'post\' \},?\s*\);/s')
        ->toMatch("/if \\(typeof ResizeObserver !== 'undefined'\\) \\{\\s*insetObserver = new ResizeObserver\\(\\(\\) => applyInset\\(element\\)\\);\\s*insetObserver\\.observe\\(element\\);/");
});

it('keeps every control of the sheet reachable on a short or zoomed viewport (WCAG 1.4.10 Reflow)', function (): void {
    preg_match('/<div\s+v-if="open"\s+ref="root"[^>]*class="([^"]*)"/', consentBannerSource(), $root);

    expect(explode(' ', $root[1] ?? ''))->toContain('max-h-dvh', 'overflow-y-auto', 'overscroll-contain');
});

it('scrolls focus above the open sheet and lets the end of the page clear it', function (): void {
    $source = consentBannerSource();

    // Focus and anchor targets stop above the sheet. The room at the end of the document is a padding of <body>, after
    // every in-flow box: a spacer inside the layout's min-h-dvh column would move the footer of a short page up.
    expect($source)
        ->toContain('const inset = `${element.offsetHeight}px`;')
        ->toContain("document.documentElement.style.setProperty('scroll-padding-bottom', inset);")
        ->toContain("document.body.style.setProperty('padding-bottom', inset);");
});

it('gives the page its own spacing back when the sheet closes or unmounts', function (): void {
    $source = consentBannerSource();

    expect($source)
        ->toContain("document.documentElement.style.removeProperty('scroll-padding-bottom');")
        ->toContain("document.body.style.removeProperty('padding-bottom');")
        ->toMatch('/function releaseInset\(\): void \{\s*insetObserver\?\.disconnect\(\);\s*insetObserver = null;/')
        ->toMatch('/watch\(\s*root,\s*\(element\) => \{\s*releaseInset\(\);\s*if \(!element\) \{\s*return;\s*\}/')
        ->toMatch('/onBeforeUnmount\(\(\) => \{[^}]*releaseInset\(\);\s*\}\);/');
});

it('touches the document only in the browser', function (): void {
    $source = consentBannerSource();

    // The module script runs during SSR: it must not reach for the DOM.
    preg_match('/<script lang="ts">(.*?)<\/script>/s', $source, $moduleScript);
    expect($moduleScript[1] ?? null)->toBeString()->not->toContain('document.');

    // In the setup script the DOM is reached only from functions, never at the top level of setup.
    preg_match('/<script setup lang="ts">(.*?)<\/script>/s', $source, $setupScript);
    $topLevel = preg_replace('/\{(?:[^{}]++|(?R))*\}/', '{}', $setupScript[1] ?? '');

    expect($topLevel)->toBeString()->not->toContain('document.')
        ->and($topLevel)->not->toContain('new ResizeObserver');
});
