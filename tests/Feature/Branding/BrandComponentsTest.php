<?php

use Illuminate\Support\Facades\Blade;

/*
 * Blade components resources/views/components/brand/{logo,mark}.blade.php.
 */

it('renders the bundled logo as WebP with a PNG fallback and a translated alternative text', function (string $locale): void {
    app()->setLocale($locale);

    $html = Blade::render('<x-brand.logo />');

    expect($html)->toContain('<source srcset="'.asset('images/brand/logo.webp').'" type="image/webp" />')
        ->toContain('src="'.asset('images/brand/logo.png').'"')
        ->toContain('alt="'.e(__('branding.logo.alt')).'"')
        ->toContain('width="600"')
        ->toContain('height="466"')
        ->not->toContain('asr-logo-plate');
})->with(['ar', 'fr', 'en']);

it('sets the logo on a light plate and adds a wordmark when asked', function (): void {
    $html = Blade::render('<x-brand.logo plate name="ASR" class="h-10" />');

    expect($html)->toContain('asr-logo-plate')
        ->toContain('>ASR</span>')
        ->toContain('class="asr-logo inline-flex h-full max-w-full items-center gap-2.5 h-10"');
});

it('shows an uploaded logo with an alternative text naming the platform', function (): void {
    app()->setLocale('en');

    $html = Blade::render('<x-brand.logo src="/storage/branding/logo.png" />');

    expect($html)->toContain('src="/storage/branding/logo.png"')
        ->toContain('alt="Algerian Social Responsibility Platform logo"')
        ->not->toContain('images/brand/logo.webp');
});

it('labels the mark for screen readers', function (string $locale, string $label): void {
    app()->setLocale($locale);

    $html = Blade::render('<x-brand.mark class="size-8" />');

    expect($html)->toContain('role="img"')
        ->toContain('aria-label="'.$label.'"')
        ->toContain('<title>'.$label.'</title>')
        ->toContain('class="asr-mark shrink-0 size-8"');
})->with([
    'Arabic' => ['ar', 'شعار ALGERIANSOR COMMUNITY'],
    'English' => ['en', 'ALGERIANSOR COMMUNITY logo'],
]);

it('hides a decorative mark from screen readers', function (): void {
    $html = Blade::render('<x-brand.mark :decorative="true" />');

    expect($html)->toContain('aria-hidden="true"')
        ->not->toContain('role="img"')
        ->not->toContain('<title>');
});

it('draws the same mark as the favicon', function (): void {
    $shapes = static function (string $svg): array {
        preg_match_all('/<(?:rect|g|path)\b[^>]*>/', $svg, $matches);

        return $matches[0];
    };

    expect($shapes(Blade::render('<x-brand.mark />')))
        ->toBe($shapes((string) file_get_contents(public_path('favicon.svg'))))
        ->toHaveCount(5);
});
