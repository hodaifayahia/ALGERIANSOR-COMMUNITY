<?php

use App\Support\Brand\Contrast;

/*
 * App\Support\Brand\Contrast: WCAG 2.x contrast ratios, checked against the pairs listed in the
 * Phase 1 contract (§6) and against oklch() input as Filament stores colours.
 */

test('the ratios match the pairs checked in the contract', function (string $text, string $background, float $ratio): void {
    expect(round(Contrast::ratio($text, $background), 2))->toBe($ratio);
})->with([
    'white on primary-600' => ['#FFFFFF', '#0E7C86', 4.95],
    'white on secondary-700' => ['#FFFFFF', '#1F6F4A', 6.12],
    'ink-900 on accent-500' => ['#1B2430', '#C8892B', 5.27],
    'gray-500 on white' => ['#697573', '#FFFFFF', 4.78],
    'gray-400 on gray-900' => ['#9EA59F', '#1B2430', 6.21],
    'ink-900 on sand-50' => ['#1B2430', '#FAF7F2', 14.65],
]);

test('the order of the colours does not matter and oklch() colours are measured as rendered', function (): void {
    expect(Contrast::ratio('#0E7C86', '#FFFFFF'))->toBe(Contrast::ratio('#FFFFFF', '#0E7C86'))
        ->and(round(Contrast::ratio('oklch(0.53619 0.08876 205.032)', '#fff'), 2))->toBe(4.95)
        ->and(Contrast::meetsAaText('#697573', '#FAF7F2'))->toBeFalse()
        ->and(Contrast::meetsAaText('#4F5B5F', '#FAF7F2'))->toBeTrue();
});

test('values that are not colours are rejected', function (): void {
    expect(fn (): float => Contrast::ratio('teal', '#FFFFFF'))->toThrow(InvalidArgumentException::class);
});
