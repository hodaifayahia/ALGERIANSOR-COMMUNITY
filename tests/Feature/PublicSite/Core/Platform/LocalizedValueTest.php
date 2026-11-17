<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\PublicSiteMode;
use App\Support\PublicSite\Sections\SectionContext;

/*
 * Placeholder rule and locale fallback (contract P3-E, §2.4): placeholders are kept only in the placeholder
 * environments and stripped everywhere else BEFORE the locale fallback.
 */

it('keeps placeholder text in the placeholder environments (local, testing)', function (): void {
    expect(PublicSiteMode::showsPlaceholders())->toBeTrue()
        ->and(LocalizedValue::resolve(['ar' => 'نص', 'fr' => '[TO FILL: texte]'], 'fr'))->toBe('[TO FILL: texte]');
});

it('strips placeholders before falling back to another locale elsewhere', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);

    expect(PublicSiteMode::showsPlaceholders())->toBeFalse()
        ->and(LocalizedValue::resolveWithLang(['ar' => 'نص مُعبّأ', 'fr' => '[TO FILL: texte]'], 'fr'))
        ->toBe(['text' => 'نص مُعبّأ', 'lang' => 'ar'])
        ->and(LocalizedValue::resolve(['ar' => '[TO FILL: نص]', 'fr' => '[TO FILL: texte]'], 'fr'))->toBeNull()
        ->and(LocalizedValue::resolve('[TO FILL: plain]', 'ar'))->toBeNull();
});

it('strips placeholders on a public demo host too', function (): void {
    app()->detectEnvironment(fn (): string => 'demo');

    expect(PublicSiteMode::showsPlaceholders())->toBeFalse()
        ->and(PublicSiteMode::showcaseEnabled())->toBeTrue()
        ->and(LocalizedValue::resolve(['ar' => '[TO FILL: نص]'], 'ar'))->toBeNull();
});

it('falls back to the requested locale, then Arabic, then any filled locale', function (): void {
    expect(LocalizedValue::resolveWithLang(['ar' => 'عربي', 'fr' => 'Français', 'en' => ''], 'en'))
        ->toBe(['text' => 'عربي', 'lang' => 'ar'])
        ->and(LocalizedValue::resolveWithLang(['ar' => '', 'fr' => '', 'en' => 'English'], 'fr'))
        ->toBe(['text' => 'English', 'lang' => 'en'])
        ->and(LocalizedValue::resolveWithLang(['ar' => null], 'ar'))->toBeNull();
});

it('resolves translation leaves recursively and recognises them', function (): void {
    expect(LocalizedValue::isTranslations(['ar' => 'a', 'fr' => 'b']))->toBeTrue()
        ->and(LocalizedValue::isTranslations(['title' => 'a']))->toBeFalse()
        ->and(LocalizedValue::isTranslations([]))->toBeFalse()
        ->and(LocalizedValue::resolve(['items' => [['title' => ['ar' => 'أ', 'en' => 'A'], 'icon' => 'award']]], 'en'))
        ->toBe(['items' => [['title' => 'A', 'icon' => 'award']]]);
});

it('gives presenters the lang of fallback text and the to-fill badge in the preview', function (): void {
    config(['asr.public_site.placeholder_environments' => []]);

    $page = new SectionContext(PublicPageKey::Home, Locale::Fr);
    $preview = new SectionContext(PublicPageKey::Home, Locale::Fr, preview: true);

    expect($page->localized(['ar' => 'نص', 'fr' => '[TO FILL: x]']))->toBe(['text' => 'نص', 'lang' => 'ar'])
        ->and($page->localized(['ar' => 'نص', 'fr' => 'Texte']))->toBe(['text' => 'Texte', 'lang' => null])
        ->and($page->text(['ar' => '[TO FILL: x]']))->toBeNull()
        ->and($preview->text(['ar' => '[TO FILL: x]']))->toBe(__('website.preview.to_fill'))
        ->and(__('website.preview.to_fill'))->not->toContain('[TO FILL');
});

it('makes every admin href safe and localized', function (): void {
    $context = new SectionContext(PublicPageKey::Home, Locale::Fr);

    expect($context->href('/about#team'))->toBe('/fr/about#team')
        ->and($context->href('/'))->toBe('/fr')
        ->and($context->href('/register'))->toBe('/register')
        ->and($context->href('#apply'))->toBe('#apply')
        ->and($context->href('https://a.test/x'))->toBe('https://a.test/x')
        ->and($context->href('javascript:alert(1)'))->toBeNull()
        ->and($context->href('//evil.test'))->toBeNull()
        ->and((new SectionContext(PublicPageKey::Home, Locale::Ar))->href('/about'))->toBe('/about');
});

it('renders Markdown through SafeMarkdown', function (): void {
    $context = new SectionContext(PublicPageKey::Impact, Locale::En);

    expect($context->markdown(['ar' => '**نص**', 'en' => '**Text** <script>x</script>']))
        ->toContain('<strong>Text</strong>')
        ->not->toContain('<script');
});
