<?php

use Illuminate\Support\Facades\Blade;

/*
 * Blade component resources/views/components/asr/progress-ring.blade.php (the profile completion rings of the hubs).
 *
 * A circle's stroke starts at 3 o'clock. The ring turns it to 12 o'clock inside the SVG, and right-to-left pages only
 * mirror the SVG, so the arc starts at the top in both reading directions. A CSS rotate utility beside the mirror
 * would be applied after it and start the Arabic ring at 6 o'clock.
 */

it('starts the arc at the top in both reading directions', function (): void {
    $html = Blade::render('<x-asr.progress-ring :value="33" :size="72" :stroke="7" />');

    expect($html)->toContain('<g transform="rotate(-90 36 36)">')
        ->toContain('class="size-full rtl:-scale-x-100"')
        ->not->toMatch('/class="[^"]*\brotate-/');
});

it('draws the arc of the value kept between 0 and 100 and announces that value to assistive technology', function (int $value, int $announced, string $dashOffset): void {
    $html = Blade::render('<x-asr.progress-ring :value="$value" :label="$label" />', ['value' => $value, 'label' => 'Profile completion']);

    expect($html)->toContain('role="progressbar"')
        ->toContain('aria-label="Profile completion"')
        ->toContain('aria-valuenow="'.$announced.'"')
        ->toContain('aria-valuetext="'.$announced.'%"')
        ->toContain('stroke-dasharray="320.442"')
        ->toContain('stroke-dashoffset="'.$dashOffset.'"');
})->with([
    'a quarter' => [25, 25, '240.332'],
    'more than 100' => [140, 100, '0'],
    'less than 0' => [-5, 0, '320.442'],
]);
