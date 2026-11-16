<?php

use App\Support\Brand\Palette;

/*
 * App\Support\Brand\Palette: the PHP mirror of the Tailwind brand tokens (resources/css/brand/tokens.css).
 */

test('the Tailwind tokens define every shade of the PHP palette with the same value', function (): void {
    preg_match_all(
        '/--color-([a-z]+)-(\d+):\s*(#[0-9A-Fa-f]{6})\s*;/',
        (string) file_get_contents(resource_path('css/brand/tokens.css')),
        $matches,
        PREG_SET_ORDER,
    );

    $tokens = [];

    foreach ($matches as [, $name, $step, $hex]) {
        $tokens[$name][(int) $step] = strtoupper($hex);
    }

    expect($tokens)->toBe(Palette::DEFAULTS);
});

test('every scale has the eleven steps from 50 to 950', function (string $name): void {
    expect(array_keys(Palette::scale($name)))->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950])
        ->and(Palette::STEPS)->toBe([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950]);
})->with(['primary', 'secondary', 'accent', 'sand', 'ink', 'gray']);

test('the anchors are the brand colours of the contract', function (string $name, string $hex): void {
    expect(Palette::anchor($name))->toBe($hex);
})->with([
    'primary teal' => ['primary', '#0E7C86'],
    'secondary palm green' => ['secondary', '#1F6F4A'],
    'accent ochre' => ['accent', '#C8892B'],
    'sand whitewash' => ['sand', '#FAF7F2'],
    'ink' => ['ink', '#1B2430'],
]);

test('hex colours are normalised to uppercase six-digit values', function (string $value, ?string $expected): void {
    expect(Palette::normalizeHex($value))->toBe($expected);
})->with([
    'lowercase' => ['#0e7c86', '#0E7C86'],
    'without hash' => ['0E7C86', '#0E7C86'],
    'three digits' => ['#a3c', '#AA33CC'],
    'surrounding spaces' => [' #C8892B ', '#C8892B'],
    'colour name' => ['teal', null],
    'five digits' => ['#0E7C8', null],
    'not hexadecimal' => ['#GGGGGG', null],
    'empty' => ['', null],
]);

test('unknown colours and steps are rejected', function (Closure $lookup): void {
    expect($lookup)->toThrow(InvalidArgumentException::class);
})->with([
    'unknown colour' => [fn (): array => Palette::scale('purple')],
    'unknown step' => [fn (): string => Palette::hex('primary', 550)],
    'colour without anchor' => [fn (): string => Palette::anchor('gray')],
]);
