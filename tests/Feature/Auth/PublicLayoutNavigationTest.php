<?php

use Illuminate\Support\Collection;

/*
 * resources/js/layouts/PublicLayout.vue keeps the main navigation reachable at every width (spec §9: keyboard
 * navigation; §17: mobile and desktop). The header shows it from one breakpoint; below that breakpoint the menu button
 * opens a panel that holds it. Each header action appears either in the header or in the panel, never in both, and
 * Escape pressed inside the open panel gives focus back to the menu button.
 * There is no browser test runner, so these guards read the component source: the classes of the template (Tailwind's
 * default breakpoints, which resources/css does not redefine) and the script.
 */

function publicLayoutSource(): string
{
    return (string) file_get_contents(base_path('resources/js/layouts/PublicLayout.vue'));
}

/**
 * The elements of the template in document order, with their attributes and the indexes of their ancestors.
 * Vue templates close (or self-close) every element, so a stack of open tags gives the nesting.
 *
 * @return Collection<int, array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}>
 */
function publicLayoutElements(): Collection
{
    expect(preg_match('/^<template>\s*$(.*)^<\/template>\s*$/ms', publicLayoutSource(), $template))->toBe(1);

    preg_match_all('/<(\/?)([A-Za-z][\w.-]*)((?:\s+[^\s"\'<>\/=]+(?:="[^"]*")?)*)\s*(\/?)>/', $template[1], $tags, PREG_SET_ORDER);

    $elements = [];
    $open = [];

    foreach ($tags as [, $closing, $tag, $attributeList, $selfClosing]) {
        if ($closing === '/') {
            $closed = array_pop($open);

            expect($closed === null ? null : $elements[$closed]['tag'])->toBe($tag, "Unbalanced </{$tag}> in PublicLayout.vue.");

            continue;
        }

        preg_match_all('/([^\s"\'<>\/=]+)(?:="([^"]*)")?/', $attributeList, $pairs, PREG_SET_ORDER);

        $attributes = [];

        foreach ($pairs as $pair) {
            $attributes[$pair[1]] = $pair[2] ?? '';
        }

        $index = count($elements);
        $elements[] = ['index' => $index, 'tag' => $tag, 'attributes' => $attributes, 'ancestors' => $open];

        if ($selfClosing === '') {
            $open[] = $index;
        }
    }

    expect($open)->toBe([], 'Unclosed elements in PublicLayout.vue.');

    return collect($elements);
}

/**
 * The menu button (the disclosure button of the header) and the panel it controls.
 *
 * @param  Collection<int, array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}>  $elements
 * @return array{0: array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}, 1: array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}}
 */
function publicLayoutMenu(Collection $elements): array
{
    $toggle = $elements->sole(fn (array $element): bool => $element['tag'] === 'button' && isset($element['attributes'][':aria-controls']));
    $panel = $elements->sole(fn (array $element): bool => ($element['attributes'][':id'] ?? null) === $toggle['attributes'][':aria-controls']);

    return [$toggle, $panel];
}

/**
 * @param  array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}  $container
 * @param  array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}  $element
 */
function publicLayoutContains(array $container, array $element): bool
{
    return in_array($container['index'], $element['ancestors'], true);
}

/**
 * The class lists of an element and of its ancestors, nearest first.
 *
 * @param  Collection<int, array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}>  $elements
 * @param  array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}  $element
 * @return list<list<string>>
 */
function publicLayoutClassChain(Collection $elements, array $element): array
{
    return array_map(
        fn (int $index): array => preg_split('/\s+/', trim($elements[$index]['attributes']['class'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [],
        array_reverse([...$element['ancestors'], $element['index']]),
    );
}

/**
 * The breakpoint from which the classes of an element or of an ancestor hide it: '' for `hidden`, 'md' for
 * `md:hidden`… or null when no class hides it.
 *
 * @param  Collection<int, array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}>  $elements
 * @param  array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}  $element
 */
function publicLayoutHiddenFrom(Collection $elements, array $element): ?string
{
    $classes = array_merge(...publicLayoutClassChain($elements, $element));

    foreach (['', 'sm', 'md', 'lg', 'xl', '2xl'] as $breakpoint) {
        if (in_array($breakpoint === '' ? 'hidden' : "{$breakpoint}:hidden", $classes, true)) {
            return $breakpoint;
        }
    }

    return null;
}

/**
 * The breakpoint from which an element hidden on small screens is shown (`hidden md:flex` on the element or on its
 * nearest hidden ancestor), or null.
 *
 * @param  Collection<int, array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}>  $elements
 * @param  array{index: int, tag: string, attributes: array<string, string>, ancestors: list<int>}  $element
 */
function publicLayoutShownFrom(Collection $elements, array $element): ?string
{
    foreach (publicLayoutClassChain($elements, $element) as $classes) {
        if (in_array('hidden', $classes, true)) {
            $shown = preg_grep('/^(sm|md|lg|xl|2xl):(block|flex|grid|inline|inline-block|inline-flex|inline-grid|contents|table|flow-root)$/', $classes) ?: [];

            return $shown === [] ? null : explode(':', (string) reset($shown))[0];
        }
    }

    return null;
}

it('hides the menu button and its panel from the breakpoint where the header shows the main navigation', function (): void {
    $elements = publicLayoutElements();
    [$toggle, $panel] = publicLayoutMenu($elements);

    $navigations = $elements->filter(fn (array $element): bool => $element['tag'] === 'nav' && ($element['attributes'][':aria-label'] ?? null) === "t('nav.label')");
    $headerNavigation = $navigations->sole(fn (array $element): bool => ! publicLayoutContains($panel, $element));
    $panelNavigation = $navigations->sole(fn (array $element): bool => publicLayoutContains($panel, $element));

    $shownFrom = publicLayoutShownFrom($elements, $headerNavigation);

    expect($shownFrom)->not->toBeNull()
        ->and(publicLayoutHiddenFrom($elements, $toggle))->toBe($shownFrom)
        ->and(publicLayoutHiddenFrom($elements, $panelNavigation))->toBe($shownFrom);
});

it('shows each header action in the header or in the menu panel, never in both', function (string $tag, ?string $href): void {
    $elements = publicLayoutElements();
    [, $panel] = publicLayoutMenu($elements);
    $header = $elements->sole(fn (array $element): bool => $element['tag'] === 'header');

    $copies = $elements->filter(fn (array $element): bool => $element['tag'] === $tag
        && ($element['attributes'][':href'] ?? null) === $href
        && publicLayoutContains($header, $element));
    $headerCopy = $copies->sole(fn (array $element): bool => ! publicLayoutContains($panel, $element));
    $panelCopy = $copies->sole(fn (array $element): bool => publicLayoutContains($panel, $element));

    $shownFrom = publicLayoutShownFrom($elements, $headerCopy);

    expect($shownFrom)->not->toBeNull()
        ->and(publicLayoutHiddenFrom($elements, $panelCopy))->toBe($shownFrom);
})->with([
    'language switcher' => ['LocaleSwitcher', null],
    'sign in' => ['Button', 'routes.login'],
    'join' => ['Button', 'routes.register'],
    'my space' => ['Button', 'user.home_url'],
    'sign out' => ['Button', 'routes.logout'],
]);

it('gives focus back to the menu button when Escape closes the menu from inside the panel', function (): void {
    [$toggle, $panel] = publicLayoutMenu(publicLayoutElements());

    expect(preg_match('/<script setup lang="ts">(.*?)<\/script>/s', publicLayoutSource(), $script))->toBe(1)
        ->and($toggle['attributes']['ref'] ?? null)->toBeString('The menu button needs a template ref to receive focus.')
        ->and($panel['attributes']['ref'] ?? null)->toBeString('The menu panel needs a template ref to know where focus is.');

    expect($script[1])
        ->toContain("'Escape'")
        ->toMatch('/\b'.preg_quote($panel['attributes']['ref'], '/').'\.value\??\.contains\(document\.activeElement\)/')
        ->toMatch('/\b'.preg_quote($toggle['attributes']['ref'], '/').'\.value\??\.focus\(\)/');
});
