<?php

use App\Enums\Locale;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Featured\FeaturedContentProvider;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Database\Seeders\PublicSiteSeeder;
use Tests\Feature\PublicSite\Sections\Narrative\Support\NarrativeSections;

/*
 * featured_now (contract §3.2, §3.4): FeaturedContent first (live), then the FICTIONAL showcase datasets only where
 * showcase is enabled, else the empty state; showcase items never link anywhere.
 */

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

final class FakeFeaturedEvents implements FeaturedContentProvider
{
    public function items(string $locale, int $limit): array
    {
        return [
            ['key' => 'live-1', 'title' => ['ar' => 'فعالية حقيقية', 'fr' => 'Événement réel', 'en' => 'Real event'], 'date' => '2026-12-01T09:00:00+01:00', 'url' => '/about'],
            ['key' => 'live-2', 'title' => 'Second', 'url' => 'javascript:alert(1)'],
            ['key' => 'no-title'],
        ];
    }
}

it('is empty outside the showcase environments when no module provides items', function (): void {
    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::FeaturedNow));

    expect($payload->source->value)->toBe('empty')
        ->and($payload->data)->toMatchArray(['events' => [], 'opportunities' => [], 'story' => null, 'join_href' => '/register']);
});

it('presents demo events, opportunities and a story in the showcase environments, without links', function (): void {
    NarrativeSections::enableShowcase();

    $section = NarrativeSections::section(SectionType::FeaturedNow);
    $ar = NarrativeSections::present($section, Locale::Ar);
    $fr = NarrativeSections::present($section, Locale::Fr);

    expect($ar->source->value)->toBe('showcase')
        ->and($ar->data['events'])->toHaveCount(3)
        ->and($ar->data['events'][0])->toHaveKeys(['key', 'title', 'summary', 'date', 'venue_type', 'venue', 'spots_left', 'image', 'url'])
        ->and(collect($ar->data['events'])->pluck('url')->unique()->all())->toBe([null])
        ->and($ar->data['events'][0]['key'])->toBe('workshop-writing-fundable-social-project')
        ->and($fr->data['events'][0]['title'])->toBe(ShowcaseRepository::read(ShowcaseDataset::Events)[0]['title']['fr'])
        ->and($ar->data['opportunities'])->not->toBeEmpty()
        ->and($ar->data['story'])->toHaveKeys(['title', 'summary', 'quote', 'author_role', 'metrics', 'image'])
        ->and($ar->data['story']['url'])->toBeNull();
});

it('prefers live items of a registered provider over the showcase', function (): void {
    NarrativeSections::enableShowcase();
    app(FeaturedContent::class)->extend(FeaturedContent::EVENTS, FakeFeaturedEvents::class);

    $payload = NarrativeSections::present(NarrativeSections::section(SectionType::FeaturedNow), Locale::Fr);

    expect($payload->source->value)->toBe('live')
        ->and(collect($payload->data['events'])->pluck('key')->all())->toBe(['live-1', 'live-2'])
        ->and($payload->data['events'][0]['title'])->toBe('Événement réel')
        ->and($payload->data['events'][0]['url'])->toBe('/fr/about')
        ->and($payload->data['events'][1]['url'])->toBeNull()
        ->and($payload->data['opportunities'])->toBe([])
        ->and($payload->data['story'])->toBeNull();
});

it('respects the blocks switched off and the limit', function (): void {
    NarrativeSections::enableShowcase();
    $section = NarrativeSections::section(SectionType::FeaturedNow);
    NarrativeSections::setOptions($section, ['show_events' => false, 'show_story' => false, 'limit' => 1]);

    $payload = NarrativeSections::present($section);

    expect($payload->data['events'])->toBe([])
        ->and($payload->data['story'])->toBeNull()
        ->and($payload->data['opportunities'])->toHaveCount(1)
        ->and($payload->data['show'])->toBe(['events' => false, 'opportunities' => true, 'story' => false]);
});
