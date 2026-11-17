<?php

use App\Enums\PublicPageKey;
use App\Enums\SectionEmptyBehaviour;
use App\Enums\SectionType;

/*
 * SectionType conventions and rules (Phase 3 contract §2.1, §3.1, §3.2).
 */

test('there are the 42 section types of the contract with snake_case values', function (): void {
    expect(SectionType::cases())->toHaveCount(42);

    foreach (SectionType::cases() as $type) {
        expect($type->value)->toMatch('/^[a-z]+(_[a-z]+)*$/');
    }
});

test('only the hero is pinned and not hideable', function (): void {
    foreach (SectionType::cases() as $type) {
        expect($type->isPinned())->toBe($type === SectionType::Hero)
            ->and($type->isHideable())->toBe($type !== SectionType::Hero);
    }
});

test('only rich_text is repeatable', function (): void {
    $repeatable = array_values(array_filter(SectionType::cases(), fn (SectionType $type): bool => $type->isRepeatable()));

    expect($repeatable)->toBe([SectionType::RichText]);
});

test('class and component names follow the studly convention', function (): void {
    expect(SectionType::WhoWeAre->component())->toBe('WhoWeAreSection')
        ->and(SectionType::WhoWeAre->presenterClass())->toBe('App\\Support\\PublicSite\\Sections\\Presenters\\WhoWeArePresenter')
        ->and(SectionType::WhoWeAre->formClass())->toBe('App\\Filament\\Admin\\Resources\\PublicPages\\Sections\\WhoWeAreSectionForm')
        ->and(SectionType::PartnerApplicationForm->component())->toBe('PartnerApplicationFormSection')
        ->and(SectionType::Faq->presenterClass())->toEndWith('\\FaqPresenter');
});

test('default anchors are the kebab case of the value', function (): void {
    expect(SectionType::WhoWeAre->defaultAnchor())->toBe('who-we-are')
        ->and(SectionType::Hero->defaultAnchor())->toBe('hero')
        ->and(SectionType::MissionVisionValues->defaultAnchor())->toBe('mission-vision-values');

    foreach (SectionType::cases() as $type) {
        expect(strlen($type->defaultAnchor()))->toBeLessThanOrEqual(60);
    }
});

test('rich_text, final_cta, newsletter_signup and faq are allowed on every page', function (SectionType $type): void {
    expect($type->allowedPages())->toBe(PublicPageKey::cases());
})->with([SectionType::RichText, SectionType::FinalCta, SectionType::NewsletterSignup, SectionType::Faq]);

test('the page header is allowed everywhere except the home page, the hero only on the home page', function (): void {
    expect(SectionType::PageHero->isAllowedOn(PublicPageKey::Home))->toBeFalse()
        ->and(SectionType::PageHero->allowedPages())->toHaveCount(count(PublicPageKey::cases()) - 1)
        ->and(SectionType::Hero->allowedPages())->toBe([PublicPageKey::Home])
        ->and(SectionType::PartnerApplicationForm->allowedPages())->toBe([PublicPageKey::ForPartners])
        ->and(SectionType::ContactDetails->allowedPages())->toBe([PublicPageKey::Contact, PublicPageKey::MediaKit])
        ->and(SectionType::Testimonials->allowedPages())->toBe([PublicPageKey::Home, PublicPageKey::ForStudents, PublicPageKey::ForTeachers, PublicPageKey::ForPartners]);
});

test('every type is allowed on at least one page', function (): void {
    foreach (SectionType::cases() as $type) {
        expect($type->allowedPages())->not->toBeEmpty();
    }
});

test('media collections exist only for the hero, impact reports and press photos', function (): void {
    foreach (SectionType::cases() as $type) {
        $expected = match ($type) {
            SectionType::Hero => ['video', 'poster', 'captions', 'images'],
            SectionType::ImpactReports => ['reports'],
            SectionType::PressPhotos => ['photos'],
            default => [],
        };

        expect($type->mediaCollections())->toBe($expected)
            ->and(array_diff($type->imageCollections(), $type->mediaCollections()))->toBe([]);
    }
});

test('live sections explain themselves when empty, the others hide', function (): void {
    $emptyState = [SectionType::LiveImpact, SectionType::FeaturedNow, SectionType::NewsSocial, SectionType::Testimonials, SectionType::Partners];

    foreach (SectionType::cases() as $type) {
        expect($type->defaultEmptyBehaviour())->toBe(
            in_array($type, $emptyState, true) ? SectionEmptyBehaviour::EmptyState : SectionEmptyBehaviour::Hide,
        );
    }
});
