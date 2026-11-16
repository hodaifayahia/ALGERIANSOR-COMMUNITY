<?php

use Tests\Feature\I18n\Support\PhysicalDirectionClasses;

test('physical utilities are reported with their logical replacement', function (string $class, string $suggestion): void {
    expect(PhysicalDirectionClasses::inToken($class))->toBe(['match' => $class, 'suggestion' => $suggestion]);
})->with([
    'margin start' => ['ml-4', 'ms-4'],
    'margin end' => ['mr-auto', 'me-auto'],
    'padding start' => ['pl-0.5', 'ps-0.5'],
    'padding end' => ['pr-px', 'pe-px'],
    'responsive variant' => ['md:ml-4', 'md:ms-4'],
    'stacked variants' => ['dark:hover:pr-2', 'dark:hover:pe-2'],
    'negative value' => ['-mr-2', '-me-2'],
    'negative value with variant' => ['lg:-ml-px', 'lg:-ms-px'],
    'arbitrary value' => ['ml-[3px]', 'ms-[3px]'],
    'css variable value' => ['pl-(--gutter)', 'ps-(--gutter)'],
    'arbitrary variant' => ['[&>svg]:mr-2', '[&>svg]:me-2'],
    'data variant' => ['data-[state=open]:pl-4', 'data-[state=open]:ps-4'],
    'inset left' => ['left-0', 'start-0'],
    'inset fraction' => ['right-1/2', 'end-1/2'],
    'inset full' => ['-left-full', '-start-full'],
    'text alignment' => ['text-left', 'text-start'],
    'text alignment with variant' => ['sm:text-right', 'sm:text-end'],
    'float' => ['float-right', 'float-end'],
    'clear' => ['clear-left', 'clear-start'],
    'rounded side' => ['rounded-l-lg', 'rounded-s-lg'],
    'rounded side without size' => ['rounded-r', 'rounded-e'],
    'rounded corner' => ['rounded-tl-xl', 'rounded-ss-xl'],
    'rounded bottom corner' => ['rounded-br-none', 'rounded-ee-none'],
    'border side' => ['border-l', 'border-s'],
    'border width' => ['border-r-2', 'border-e-2'],
    'border colour' => ['border-l-primary-500', 'border-s-primary-500'],
    'scroll margin' => ['scroll-ml-4', 'scroll-ms-4'],
    'important prefix' => ['!ml-2', '!ms-2'],
    'important suffix' => ['pr-3!', 'pe-3!'],
    'important with variant' => ['md:!text-left', 'md:!text-start'],
]);

test('logical, symmetric and direction-scoped classes are accepted', function (string $class): void {
    expect(PhysicalDirectionClasses::inToken($class))->toBeNull();
})->with([
    'ms-4', 'me-auto', 'ps-2', 'pe-px', 'start-0', 'end-1/2', 'text-start', 'text-end', 'text-center',
    'float-start', 'rounded-s-lg', 'rounded-ss-xl', 'rounded-t-lg', 'rounded-b-none', 'rounded-lg',
    'border-s', 'border-e-2', 'border-x', 'border-lime-500', 'border-red-500', 'px-4', 'mx-auto',
    'inset-x-0', 'space-x-4', 'place-items-center', 'translate-x-1/2', 'leading-relaxed',
    'rtl:mr-2', 'ltr:ml-2', 'ltr:md:pl-4', '[dir=rtl]:pl-4',
    'x-on:keydown.arrow-left', 'heroicon-o-arrow-left', 'chevron-left', 'left-arrow', 'right-to-left',
    'https://example.com/left-1', 'margin-left:',
]);

test('class lists in Vue, Blade and TypeScript source are scanned token by token', function (): void {
    $findings = PhysicalDirectionClasses::inLine(<<<'HTML'
        <div class="flex ml-4 ms-2" :class="{ 'pr-2': open, 'pe-2': !open }" @class(['text-left' => $wide])>
        HTML);

    expect(array_column($findings, 'match'))->toBe(['ml-4', 'pr-2', 'text-left']);
});

test('physical CSS declarations in inline styles and style blocks are reported', function (string $line, string $match, string $suggestion): void {
    expect(PhysicalDirectionClasses::inLine($line))->toBe([['match' => $match, 'suggestion' => $suggestion]]);
})->with([
    ['.card { margin-left: 1rem; }', 'margin-left', 'margin-inline-start'],
    ['<p style="padding-right:4px">', 'padding-right', 'padding-inline-end'],
    ['border-left-color: red;', 'border-left-color', 'border-inline-start-color'],
    ['<td style="text-align: left">', 'text-align: left', 'text-align: start'],
    ['float: right;', 'float: right', 'float: inline-end'],
    ['<div class="[padding-left:4px]">', 'padding-left', 'padding-inline-start'],
]);

test('logical CSS declarations are accepted', function (string $line): void {
    expect(PhysicalDirectionClasses::inLine($line))->toBe([]);
})->with([
    '.card { margin-inline-start: 1rem; }',
    '<td style="text-align: start">',
    'inset-inline-end: 0;',
    'transform: translateX(-50%);',
]);
