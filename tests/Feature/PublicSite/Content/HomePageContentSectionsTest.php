<?php

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Support\PublicSite\PublicPageBuilder;
use Database\Seeders\PublicSiteSeeder;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * The content library sections on the seeded homepage (contract §3.3, §3.4): showcase content in showcase
 * environments, honest empty states (or nothing) in production, and the seeded FAQ always live.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

/**
 * @return array<string, array<string, mixed>>
 */
function homeContentSections(): array
{
    $build = app(PublicPageBuilder::class)->build(PublicPageKey::Home, Locale::Ar, 'a');

    return collect($build['sections'])
        ->filter(fn (array $section): bool => in_array($section['type'], ['testimonials', 'partners', 'team', 'media_mentions', 'faq'], true))
        ->keyBy('type')
        ->all();
}

it('shows the demo testimonials, partners and media mentions in showcase environments', function (): void {
    ContentFixtures::showcaseMode();

    $sections = homeContentSections();

    expect($sections['testimonials']['source'])->toBe('showcase')
        ->and($sections['partners']['source'])->toBe('showcase')
        ->and($sections['media_mentions']['source'])->toBe('showcase')
        ->and($sections['faq']['source'])->toBe('live')
        ->and($sections)->not->toHaveKey('team');
});

it('shows empty states or nothing in production, and the seeded FAQ', function (): void {
    ContentFixtures::productionMode();

    $sections = homeContentSections();

    expect($sections['testimonials']['source'])->toBe('empty')
        ->and($sections['partners']['source'])->toBe('empty')
        ->and($sections['partners']['data']['become_partner_href'])->not->toBeNull()
        ->and($sections)->not->toHaveKey('media_mentions')
        ->and($sections)->not->toHaveKey('team')
        ->and($sections['faq']['source'])->toBe('live')
        ->and($sections['faq']['data']['groups'])->not->toBeEmpty()
        ->and(json_encode($sections, JSON_UNESCAPED_UNICODE))->not->toContain('[TO FILL');
});
