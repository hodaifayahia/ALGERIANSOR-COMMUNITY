<?php

use App\Enums\FaqCategory;
use App\Enums\LegalPageKey;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;

/*
 * Public and legal page keys (Phase 3 contract §2.1, §3.3, §5.3).
 */

test('page keys map to their paths and route names', function (PublicPageKey $key, string $path, string $route): void {
    expect($key->path())->toBe($path)
        ->and($key->routeName())->toBe($route);
})->with([
    [PublicPageKey::Home, '', 'home'],
    [PublicPageKey::About, 'about', 'about'],
    [PublicPageKey::App, 'app', 'app'],
    [PublicPageKey::ForStudents, 'for-students', 'for-students'],
    [PublicPageKey::ForTeachers, 'for-teachers', 'for-teachers'],
    [PublicPageKey::ForPartners, 'for-partners', 'for-partners'],
    [PublicPageKey::Impact, 'impact', 'impact'],
    [PublicPageKey::MediaKit, 'media-kit', 'media-kit'],
    [PublicPageKey::Contact, 'contact', 'contact'],
]);

test('the home page lists the 16 builder sections of Landing v2 plus the hidden values block', function (): void {
    expect(PublicPageKey::Home->defaultSections())->toBe([
        SectionType::Hero,
        SectionType::WhoWeAre,
        SectionType::Partnership,
        SectionType::FeatureTour,
        SectionType::Audiences,
        SectionType::HowItWorks,
        SectionType::LiveImpact,
        SectionType::FeaturedNow,
        SectionType::AppShowcase,
        SectionType::Testimonials,
        SectionType::Partners,
        SectionType::Team,
        SectionType::MediaMentions,
        SectionType::NewsSocial,
        SectionType::Faq,
        SectionType::FinalCta,
        SectionType::ValuesBlock,
    ]);
});

test('every default section is allowed on its page and appears once unless repeatable', function (PublicPageKey $key): void {
    $sections = $key->defaultSections();

    foreach ($sections as $type) {
        expect($type->isAllowedOn($key))->toBeTrue("{$type->value} is not allowed on {$key->value}");
    }

    $values = array_map(fn (SectionType $type): string => $type->value, $sections);

    expect($values)->toBe(array_values(array_unique($values)));
})->with(PublicPageKey::cases());

test('only the home page has the pinned hero, every other page starts with its page header', function (PublicPageKey $key): void {
    $first = $key->defaultSections()[0];

    expect($first)->toBe($key === PublicPageKey::Home ? SectionType::Hero : SectionType::PageHero);
})->with(PublicPageKey::cases());

test('sitemap priority, change frequency and schema type follow the contract', function (): void {
    expect(PublicPageKey::Home->sitemapPriority())->toBe('1.0')
        ->and(PublicPageKey::ForPartners->sitemapPriority())->toBe('0.8')
        ->and(PublicPageKey::Contact->sitemapPriority())->toBe('0.6')
        ->and(PublicPageKey::Impact->changeFrequency())->toBe('daily')
        ->and(PublicPageKey::About->changeFrequency())->toBe('weekly')
        ->and(PublicPageKey::About->schemaType())->toBe('AboutPage')
        ->and(PublicPageKey::Contact->schemaType())->toBe('ContactPage')
        ->and(PublicPageKey::Home->schemaType())->toBe('WebPage');
});

test('legal page keys are their own route names and paths', function (LegalPageKey $key): void {
    expect($key->routeName())->toBe($key->value)
        ->and($key->path())->toBe($key->value);
})->with(LegalPageKey::cases());

test('each FAQ category has an anchor, an order and a canonical page that shows a FAQ section', function (FaqCategory $category): void {
    expect($category->anchor())->toBe('faq-'.$category->value)
        ->and($category->canonicalPage()->defaultSections())->toContain(SectionType::Faq);
})->with(FaqCategory::cases());

test('FAQ categories are ordered 1 to 6 in declaration order', function (): void {
    expect(array_map(fn (FaqCategory $category): int => $category->order(), FaqCategory::cases()))->toBe([1, 2, 3, 4, 5, 6])
        ->and(FaqCategory::Privacy->canonicalPage())->toBe(PublicPageKey::Home)
        ->and(FaqCategory::App->canonicalPage())->toBe(PublicPageKey::App);
});
