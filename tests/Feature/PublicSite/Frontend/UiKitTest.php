<?php

/*
 * The shared UI kit (Phase 3 contract §10.3, §10.7) as other tracks rely on it. There is no browser test runner,
 * so these guards read the component sources and the stylesheet: the accessibility attributes, the reduced-motion
 * fallbacks and the typed image preload.
 */

function frontendComponentSource(string $path): string
{
    return (string) file_get_contents(resource_path("js/components/{$path}"));
}

/**
 * The declarations of resources/css/app.css with the at-rules that enclose them.
 *
 * @return list<array{property: string, value: string, context: list<string>}>
 */
function frontendCssDeclarations(): array
{
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(resource_path('css/app.css')));
    $declarations = [];
    $stack = [];
    $buffer = '';

    foreach (str_split($css) as $character) {
        if ($character === '{') {
            $stack[] = trim($buffer);
            $buffer = '';
        } elseif ($character === '}') {
            foreach (array_filter(array_map('trim', explode(';', $buffer))) as $declaration) {
                if (str_contains($declaration, ':')) {
                    [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                    $declarations[] = ['property' => $property, 'value' => $value, 'context' => $stack];
                }
            }

            array_pop($stack);
            $buffer = '';
        } elseif ($character === ';' && $stack === []) {
            $buffer = '';
        } else {
            $buffer .= $character;
        }
    }

    return $declarations;
}

it('marks text that fell back to another locale with lang and dir in SectionShell', function (): void {
    $shell = frontendComponentSource('site/SectionShell.vue');

    expect($shell)
        ->toContain(':lang="section.heading_lang"')
        ->toContain(':dir="direction(section.heading_lang)"')
        ->toContain(':lang="section.intro_lang"')
        ->toContain(':dir="direction(section.intro_lang)"')
        ->toContain("return lang === 'ar' ? 'rtl' : 'ltr';")
        ->toContain(':aria-labelledby="section.heading ? headingId : undefined"')
        ->toContain("const isShowcase = computed(() => props.section.source === 'showcase');")
        ->toContain("t('ui.demo_badge')")
        ->toContain("t('ui.demo_notice')");
});

it('types the preload of a responsive image for the format the picture picks first', function (): void {
    $image = frontendComponentSource('site/ResponsiveImage.vue');

    $avif = strpos($image, "type: 'image/avif', srcset: props.image.avif_srcset");
    $webp = strpos($image, "type: 'image/webp', srcset: props.image.webp_srcset");

    expect($avif)->toBeInt()
        ->and($webp)->toBeInt()
        ->and($avif)->toBeLessThan($webp)
        ->and(strpos($image, '<source v-if="image.avif_srcset" type="image/avif"'))
        ->toBeLessThan(strpos($image, '<source v-if="image.webp_srcset" type="image/webp"'))
        ->and($image)->toContain('decoding="async"')
        ->toContain(':width="image.width ?? undefined"')
        ->toContain(':height="image.height ?? undefined"');
});

it('never rotates the carousel by itself and labels its slides', function (): void {
    $carousel = frontendComponentSource('site/ScrollCarousel.vue');

    expect($carousel)
        ->not->toMatch('/setInterval|setTimeout|autoplay/i')
        ->toContain(':aria-roledescription="t(\'ui.carousel\')"')
        ->toContain('role="group"')
        ->toContain(':aria-roledescription="t(\'ui.slide\')"')
        ->toContain("t('ui.slide_status', { current: index + 1, total })")
        ->toContain('aria-live="polite"');
});

it('keeps keyboard focus on the carousel buttons at the ends by marking them aria-disabled', function (): void {
    $carousel = frontendComponentSource('site/ScrollCarousel.vue');

    expect($carousel)
        ->not->toMatch('/\s:?disabled="/')
        ->not->toMatch('/(?<![-\w])disabled:/')
        ->toContain(':aria-disabled="atStart ? \'true\' : undefined"')
        ->toContain(':aria-disabled="atEnd ? \'true\' : undefined"')
        ->toContain('aria-disabled:cursor-not-allowed aria-disabled:opacity-40')
        ->toMatch('/function previous\(\): void \{\s+if \(atStart\.value\) \{\s+return;\s+\}/')
        ->toMatch('/function next\(\): void \{\s+if \(atEnd\.value\) \{\s+return;\s+\}/');
});

it('never announces a carousel slide outside the first to the last', function (): void {
    $carousel = frontendComponentSource('site/ScrollCarousel.vue');

    expect($carousel)
        ->toContain('const clamped = Math.max(0, Math.min(index, total.value - 1));')
        ->toContain('if (clamped !== index || !target || !track.value) {')
        ->toContain("t('ui.slide_status', { current: clamped + 1, total: total.value })")
        ->not->toContain("t('ui.slide_status', { current: index + 1, total: total.value })");
});

it('lets the visitor pause the marquee and hides its duplicate from assistive technologies', function (): void {
    $marquee = frontendComponentSource('site/LogoMarquee.vue');

    expect($marquee)
        ->toContain(':aria-hidden="isCopy ? \'true\' : undefined"')
        ->toContain(':inert="isCopy || undefined"')
        ->toContain("t('ui.resume_motion')")
        ->toContain("t('ui.pause_motion')");
});

it('marks a partner name that fell back to another locale with lang and dir in the marquee', function (): void {
    $marquee = frontendComponentSource('site/LogoMarquee.vue');

    expect($marquee)
        ->toContain('name_lang?: LocaleCode | null;')
        ->toContain(':lang="item.name_lang ?? undefined"')
        ->toContain(':dir="direction(item.name_lang)"')
        ->toContain("return lang === 'ar' ? 'rtl' : 'ltr';")
        ->toMatch('/:dir="direction\(item\.name_lang\)"\s+:class="item\.logo \? \'sr-only\' : \'max-w-40 text-sm font-medium\'"\s*>\{\{ item\.name \}\}/');
});

it('runs every animation and transition of app.css only when motion is allowed', function (): void {
    $moving = array_filter(
        frontendCssDeclarations(),
        fn (array $declaration): bool => in_array($declaration['property'], ['animation', 'animation-name', 'transition'], true),
    );

    expect($moving)->not->toBeEmpty();

    foreach ($moving as $declaration) {
        expect(implode(' ', $declaration['context']))->toContain('prefers-reduced-motion: no-preference');
    }

    $reduced = array_filter(
        frontendCssDeclarations(),
        fn (array $declaration): bool => str_contains(implode(' ', $declaration['context']), 'prefers-reduced-motion: reduce')
            && $declaration['property'] === 'display' && $declaration['value'] === 'none',
    );

    expect($reduced)->not->toBeEmpty('Under reduced motion the marquee copy and its pause button must be hidden.');
});

it('keeps focused elements clear of the sticky header and mobile bar', function (): void {
    $padding = array_filter(
        frontendCssDeclarations(),
        fn (array $declaration): bool => str_starts_with($declaration['property'], 'scroll-padding'),
    );

    expect(array_column($padding, 'property'))->toContain('scroll-padding-top', 'scroll-padding-bottom');
});

it('counts up only after hydration and reads the final value to assistive technologies', function (): void {
    $counter = frontendComponentSource('site/AnimatedCounter.vue');

    expect($counter)
        ->toContain('const shown = ref(props.value);')
        ->toContain('<span aria-hidden="true">{{ shownText }}</span>')
        ->toContain('<span class="sr-only">{{ finalText }}</span>')
        ->toContain('prefersReducedMotion()')
        ->toContain('tabular-nums');
});

it('injects the background video only on fast connections with motion allowed, with a pause button', function (): void {
    $video = frontendComponentSource('site/BackgroundVideo.vue');

    expect($video)
        ->toContain('preload="none"')
        ->toContain('saveData.value === true')
        ->toContain("effectiveType.value === '4g'")
        ->toContain('prefersReducedMotion()')
        ->toContain("t('ui.video_pause')")
        ->toContain('<video')
        ->toMatch('/<video\s+v-if="enabled"/');
});

it('draws the empty state on a solid surface so its text keeps its contrast on dark section tones', function (): void {
    preg_match('/<template>\s*<div\s+class="([^"]*)"/', frontendComponentSource('site/EmptyState.vue'), $root);
    $classes = explode(' ', $root[1] ?? '');

    expect($classes)->toContain('bg-white', 'dark:bg-ink-900')
        ->and(array_filter($classes, fn (string $class): bool => preg_match('/^(?:dark:)?bg-[a-z0-9-]+\/\d+$/', $class) === 1))->toBe([]);
});

it('names the background video as an image only when it has a label, and keeps its toggle above later siblings', function (): void {
    $video = frontendComponentSource('site/BackgroundVideo.vue');

    expect($video)
        ->toMatch("/if \\(props\\.label\\.trim\\(\\) !== ''\\) \\{\\s*return \\{ role: 'img', 'aria-label': props\\.label \\};\\s*\\}\\s*return \\{ 'aria-hidden': 'true' \\};/")
        ->toContain('<div v-bind="imageAttributes" class="size-full">')
        ->not->toContain('role="img" :aria-label="label"')
        ->toMatch('/<button\s+v-if="enabled && visible"\s+type="button"\s+class="[^"]*\bz-10\b/');
});

it('gives each chart a text alternative and a data table', function (string $chart): void {
    $source = frontendComponentSource("charts/{$chart}.vue");

    expect($source)
        ->toContain('role="img"')
        ->toContain(':aria-label="summary"')
        ->toContain('<ChartTable :title="title" :series="series" />');

    expect(frontendComponentSource('charts/ChartTable.vue'))
        ->toContain(':aria-expanded="open"')
        ->toContain("t('ui.show_table')")
        ->toContain('<caption class="sr-only">');
})->with(['BarChart', 'LineChart']);

it('loads nothing from a map provider in the map facade', function (): void {
    expect(frontendComponentSource('site/MapFacade.vue'))
        ->not->toMatch('/<iframe\b|<script\s[^>]*src=|<img\s[^>]*src="(?:https?:)?\/\//i')
        ->toContain('target="_blank"')
        ->toContain('rel="noopener noreferrer"');
});
