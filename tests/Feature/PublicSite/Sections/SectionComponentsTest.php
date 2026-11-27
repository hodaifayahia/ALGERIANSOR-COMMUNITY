<?php

/*
 * Guards for the section components (Phase 3 contract §10.3, §10.7): contrast checked in light and dark modes,
 * carousel slides that fit their slot, a background video that can always be paused (WCAG 2.2.2).
 *
 * There is no browser test runner, so these tests read the Vue templates. The contrast guard resolves, for every text
 * node of a section, the text colour and the background it gets from its own classes, its ancestors and the
 * SectionShell tone, then computes the WCAG ratio from the brand tokens (resources/css/brand/tokens.css). Components
 * that own their colours (buttons, cards, icons…) are not followed; the few that print text in the colour they
 * inherit are.
 */

/**
 * Absolute path of a file of the application (datasets are built before the application boots).
 */
function sectionGuardPath(string $path): string
{
    return dirname(__DIR__, 4).'/'.$path;
}

function sectionGuardSource(string $file): string
{
    return (string) file_get_contents(sectionGuardPath("resources/js/components/sections/{$file}"));
}

/**
 * @return array<string, array{0: string}>
 */
function sectionGuardFiles(): array
{
    $files = [];

    foreach (glob(sectionGuardPath('resources/js/components/sections/*.vue')) ?: [] as $path) {
        $files[basename($path)] = [basename($path)];
    }

    return $files;
}

/**
 * The elements of a single-file component's template in document order, each with its parent's index and whether
 * text (literal or `{{ }}`) sits directly inside it.
 *
 * @return list<array{tag: string, attributes: string, classes: list<string>, line: int, text: bool, parent: int|null}>
 */
function sectionGuardElements(string $source): array
{
    $start = strpos($source, '<template>');
    $end = strrpos($source, '</template>');

    if ($start === false || $end === false) {
        return [];
    }

    $offset = $start + strlen('<template>');
    $template = (string) preg_replace_callback(
        '/<!--.*?-->/s',
        fn (array $comment): string => str_repeat(' ', strlen($comment[0])),
        substr($source, $offset, $end - $offset),
    );

    preg_match_all(
        '~<(/?)([A-Za-z][\w.:-]*)((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~s',
        $template,
        $matches,
        PREG_SET_ORDER | PREG_OFFSET_CAPTURE,
    );

    $void = ['area', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    $elements = [];
    $stack = [];
    $cursor = 0;

    foreach ($matches as $match) {
        [$whole, $position] = $match[0];

        if ($stack !== [] && trim(substr($template, $cursor, $position - $cursor)) !== '') {
            $elements[$stack[array_key_last($stack)]]['text'] = true;
        }

        $cursor = $position + strlen($whole);
        $tag = $match[2][0];

        if ($match[1][0] === '/') {
            while ($stack !== []) {
                if ($elements[array_pop($stack)]['tag'] === $tag) {
                    break;
                }
            }

            continue;
        }

        $attributes = $match[3][0];
        preg_match('/(?:^|\s)class="([^"]*)"/', $attributes, $class);

        $elements[] = [
            'tag' => $tag,
            'attributes' => $attributes,
            'classes' => preg_split('/\s+/', trim($class[1] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [],
            'line' => substr_count(substr($source, 0, $offset + $position), "\n") + 1,
            'text' => false,
            'parent' => $stack === [] ? null : $stack[array_key_last($stack)],
        ];

        if (! str_ends_with(rtrim($attributes), '/') && ! in_array(strtolower($tag), $void, true)) {
            $stack[] = array_key_last($elements);
        }
    }

    return $elements;
}

/**
 * The brand colours by utility name (`ink-600`, `white`…) as RGB.
 *
 * @return array<string, array{0: float, 1: float, 2: float}>
 */
function sectionGuardPalette(): array
{
    preg_match_all(
        '/--color-([a-z]+-\d+):\s*#([0-9a-f]{6})\b/i',
        (string) file_get_contents(sectionGuardPath('resources/css/brand/tokens.css')),
        $matches,
        PREG_SET_ORDER,
    );

    $palette = ['white' => [255.0, 255.0, 255.0], 'black' => [0.0, 0.0, 0.0]];

    foreach ($matches as [, $name, $hex]) {
        $palette[$name] = array_map(fn (string $pair): float => (float) hexdec($pair), str_split($hex, 2));
    }

    return $palette;
}

/**
 * The colour of a utility value (`white/85`, `primary-800`), as RGB plus alpha, or null for other values
 * (`text-sm`, `bg-linear-to-t`, `bg-zellige`…).
 *
 * @param  array<string, array{0: float, 1: float, 2: float}>  $palette
 * @return array{0: float, 1: float, 2: float, 3: float}|null
 */
function sectionGuardColour(string $value, array $palette): ?array
{
    if (preg_match('~^([a-z]+(?:-\d+)?)(?:/(\d+))?$~', $value, $match) !== 1 || ! isset($palette[$match[1]])) {
        return null;
    }

    return [...$palette[$match[1]], isset($match[2]) ? (int) $match[2] / 100 : 1.0];
}

/**
 * @param  array{0: float, 1: float, 2: float, 3: float}  $top
 * @param  array{0: float, 1: float, 2: float}  $under
 * @return array{0: float, 1: float, 2: float}
 */
function sectionGuardBlend(array $top, array $under): array
{
    return [
        $top[0] * $top[3] + $under[0] * (1 - $top[3]),
        $top[1] * $top[3] + $under[1] * (1 - $top[3]),
        $top[2] * $top[3] + $under[2] * (1 - $top[3]),
    ];
}

/**
 * @param  array{0: float, 1: float, 2: float}  $first
 * @param  array{0: float, 1: float, 2: float}  $second
 */
function sectionGuardContrast(array $first, array $second): float
{
    $luminance = function (array $rgb): float {
        $channels = array_map(function (float $channel): float {
            $value = $channel / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    };

    $lighter = max($luminance($first), $luminance($second));
    $darker = min($luminance($first), $luminance($second));

    return ($lighter + 0.05) / ($darker + 0.05);
}

/**
 * The colour a utility prefix (`bg`, `text`, `from`…) sets in one mode: `dark:` variants win in dark mode, the last
 * class wins otherwise; hover, focus and breakpoint variants are ignored.
 *
 * @param  list<string>  $classes
 * @param  array<string, array{0: float, 1: float, 2: float}>  $palette
 * @return array{0: float, 1: float, 2: float, 3: float}|null
 */
function sectionGuardUtility(array $classes, string $prefix, string $mode, array $palette): ?array
{
    $value = null;
    $fromDarkVariant = false;

    foreach ($classes as $class) {
        $isDark = str_starts_with($class, "dark:{$prefix}-");

        if ((! $isDark && ! str_starts_with($class, "{$prefix}-")) || ($isDark && $mode !== 'dark')) {
            continue;
        }

        $colour = sectionGuardColour(substr($class, strlen($isDark ? "dark:{$prefix}-" : "{$prefix}-")), $palette);

        if ($colour !== null && ($isDark || ! $fromDarkVariant)) {
            $value = $colour;
            $fromDarkVariant = $isDark;
        }
    }

    return $value;
}

/**
 * The backgrounds (several for a gradient: one per stop) and the text colour of an element in one mode, from its
 * parent's and its own classes.
 *
 * @param  array{bg: list<array{0: float, 1: float, 2: float}>, text: array{0: float, 1: float, 2: float, 3: float}|null}  $parent
 * @param  list<string>  $classes
 * @param  array<string, array{0: float, 1: float, 2: float}>  $palette
 * @return array{bg: list<array{0: float, 1: float, 2: float}>, text: array{0: float, 1: float, 2: float, 3: float}|null}
 */
function sectionGuardApply(array $parent, array $classes, string $mode, array $palette): array
{
    $isGradient = preg_grep('/^(?:dark:)?bg-(?:linear|radial|conic)-/', $classes) !== [];
    $layers = $isGradient
        ? array_filter(array_map(
            fn (string $stop): ?array => sectionGuardUtility($classes, $stop, $mode, $palette),
            ['from', 'via', 'to'],
        ))
        : array_filter([sectionGuardUtility($classes, 'bg', $mode, $palette)]);

    $backgrounds = [];

    foreach ($layers as $layer) {
        foreach ($parent['bg'] as $under) {
            $backgrounds[] = sectionGuardBlend($layer, $under);
        }
    }

    return [
        'bg' => $backgrounds === [] ? $parent['bg'] : $backgrounds,
        'text' => sectionGuardUtility($classes, 'text', $mode, $palette) ?? $parent['text'],
    ];
}

/**
 * Text nodes of a section whose colour falls below 4.5:1 on their background, in light or dark mode.
 *
 * @return list<string>
 */
function sectionGuardContrastViolations(string $file): array
{
    $source = sectionGuardSource($file);
    $palette = sectionGuardPalette();

    preg_match_all(
        "/(plain|sand|primary|ink): '([^']*)'/",
        (string) file_get_contents(sectionGuardPath('resources/js/components/site/SectionShell.vue')),
        $toneMatches,
        PREG_SET_ORDER,
    );

    $toneClasses = [];

    foreach ($toneMatches as [, $tone, $classes]) {
        $toneClasses[$tone] = preg_split('/\s+/', $classes, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    // The page canvas under every section (tokens.css: --asr-canvas and --asr-on-surface).
    $canvas = [
        'light' => ['bg' => [$palette['sand-50']], 'text' => [...$palette['ink-900'], 1.0]],
        'dark' => ['bg' => [$palette['ink-950']], 'text' => [...$palette['sand-50'], 1.0]],
    ];

    preg_match('/<SectionShell\b[^>]*?\s(:?)tone="([^"]*)"/s', $source, $toneAttribute);
    $tones = match (true) {
        $toneAttribute === [] => ['plain'],
        $toneAttribute[1] === ':' => preg_match_all("/'(plain|sand|primary|ink)'/", $toneAttribute[2], $literal) ? $literal[1] : ['plain'],
        default => [$toneAttribute[2]],
    };

    // Components that print their text in the colour they inherit (followed); other components own their colours.
    $inheriting = ['AnimatedCounter', 'BarChart', 'LineChart', 'LandingLink', 'Link', 'ScrollCarousel', 'Transition', 'TransitionGroup'];
    $printing = ['AnimatedCounter', 'BarChart', 'LineChart'];

    $elements = sectionGuardElements($source);
    $violations = [];

    foreach ($tones as $tone) {
        foreach (['light', 'dark'] as $mode) {
            $toneContext = sectionGuardApply($canvas[$mode], $toneClasses[$tone] ?? [], $mode, $palette);
            $contexts = [];

            foreach ($elements as $index => $element) {
                $parent = $element['parent'] === null ? null : $contexts[$element['parent']];
                $isComponent = ctype_upper($element['tag'][0]);

                $context = match (true) {
                    $element['tag'] === 'SectionShell' => $toneContext,
                    $element['parent'] !== null && $parent === null => null,
                    $isComponent && ! in_array($element['tag'], $inheriting, true) => null,
                    // Hidden from assistive technologies (decoration, WCAG 1.4.3 exception) or visually hidden.
                    str_contains($element['attributes'], 'aria-hidden="true"') => null,
                    in_array('sr-only', $element['classes'], true) => null,
                    default => sectionGuardApply($parent ?? $toneContext, $element['classes'], $mode, $palette),
                };

                $contexts[$index] = $context;

                $isChecked = in_array($element['tag'], $printing, true) || $element['text'];

                if ($context === null || $context['text'] === null || ! $isChecked) {
                    continue;
                }

                $text = $context['text'];
                $ratio = min(array_map(
                    fn (array $background): float => sectionGuardContrast(sectionGuardBlend($text, $background), $background),
                    $context['bg'],
                ));

                if ($ratio < 4.5) {
                    $violations[] = sprintf('%s:%d <%s> %s tone, %s mode: %.2f:1', $file, $element['line'], $element['tag'], $tone, $mode, $ratio);
                }
            }
        }
    }

    return $violations;
}

it('keeps every text of a section readable on its background in light and dark modes', function (string $file): void {
    expect(sectionGuardContrastViolations($file))->toBe([]);
})->with(sectionGuardFiles());

it('places the live impact empty state on a solid card surface', function (): void {
    $elements = sectionGuardElements(sectionGuardSource('LiveImpactSection.vue'));
    $emptyState = collect($elements)->firstWhere('tag', 'EmptyState');

    expect($emptyState)->not->toBeNull()
        ->and($emptyState['parent'])->not->toBeNull()
        ->and($elements[$emptyState['parent']]['classes'])->toContain('bg-white', 'dark:bg-ink-900');
});

it('sizes carousel slides through the carousel, never from inside the slide', function (string $file): void {
    $elements = sectionGuardElements(sectionGuardSource($file));
    $slots = array_keys(array_filter(
        $elements,
        fn (array $element): bool => $element['tag'] === 'template' && str_contains($element['attributes'], '#item'),
    ));

    expect($slots)->not->toBeEmpty();

    foreach ($elements as $element) {
        if (! in_array($element['parent'], $slots, true)) {
            continue;
        }

        $widths = array_filter(
            $element['classes'],
            fn (string $class): bool => preg_match('/^(?:[\w-]+:)*(?:min-)?w-(?!full$)/', $class) === 1,
        );

        expect($widths)->toBe([], "A slide wider than its carousel slot overlaps the next one: pass the width as slide-class ({$file}:{$element['line']}).");
    }
})->with(array_filter(
    sectionGuardFiles(),
    fn (array $file): bool => str_contains(sectionGuardSource($file[0]), '<ScrollCarousel'),
));

it('keeps the hero focused: one centred screen, one h1, two calls to action and no cover image (ADR-135)', function (): void {
    $source = sectionGuardSource('HeroSection.vue');
    $elements = collect(sectionGuardElements($source));

    expect($elements->where('tag', 'h1'))->toHaveCount(1)
        // The signed-in and guest primary buttons are alternatives (v-if / v-else-if): two buttons at most show.
        ->and($elements->where('tag', 'LandingButton'))->toHaveCount(3)
        ->and($source)->toContain('v-else-if="data.primary_cta && data.primary_href"')
        // The headline fills the first screen (below the 4rem header), centred.
        ->and($source)->toContain('min-h-[calc(100svh-')
        ->and($source)->toContain('text-center');

    foreach (['ResponsiveImage', 'BackgroundVideo', 'AnimatedCounter', 'PhoneMockup', 'ScrollCarousel', 'h2', 'ul'] as $removed) {
        expect($elements->where('tag', $removed))->toBeEmpty("The hero does not render <{$removed}>.");
    }

    // No gradients or decorative display face; the brand's zellige and a Mozabite arch frame the headline (ADR-135).
    expect($source)->not->toMatch('/\b(?:bg-linear|bg-gradient|font-display)/');
});

it('rotates the headline accessibly: whole headline for screen readers, pause button, still with reduced motion', function (): void {
    $source = sectionGuardSource('HeroSection.vue');

    expect($source)->toContain('<span class="sr-only">{{ data.headline }}</span>')
        ->and($source)->toContain("t('landing.hero.rotation.pause')")
        ->and($source)->toContain("t('landing.hero.rotation.play')")
        ->and($source)->toContain('usePreferredReducedMotion()')
        ->and($source)->toContain('useDocumentVisibility()')
        ->and($source)->toContain('motion-reduce:transition-none');
});
