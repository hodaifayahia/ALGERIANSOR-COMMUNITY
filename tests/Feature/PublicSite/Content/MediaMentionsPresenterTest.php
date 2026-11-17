<?php

use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Enums\PublicPageKey;
use App\Enums\SectionSource;
use App\Enums\SectionType;
use App\Enums\ShowcaseDataset;
use App\Models\MediaMention;
use App\Support\PublicSite\Sections\Presenters\MediaMentionsPresenter;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Media mentions section presenter (contract §3.2, §2.1): published mentions latest first within the limit, safe
 * links only, the showcase dataset with its outlet types mapped (web → online), never linked.
 */

function presentMediaMentions(?array $options = null, Locale $locale = Locale::Ar): SectionPayload
{
    return app(MediaMentionsPresenter::class)->present(
        ContentFixtures::section(SectionType::MediaMentions, $options ?? ['limit' => 6]),
        ContentFixtures::context(PublicPageKey::Home, $locale),
    );
}

it('shows published mentions latest first within the limit', function (): void {
    $old = MediaMention::factory()->create(['published_on' => '2026-01-10']);
    $recent = MediaMention::factory()->kind(MediaMentionKind::Tv)->create(['published_on' => '2026-10-01']);
    $undated = MediaMention::factory()->create(['published_on' => null]);
    MediaMention::factory()->unpublished()->create(['published_on' => '2026-11-01']);

    $payload = presentMediaMentions(['limit' => 3]);

    expect($payload->source)->toBe(SectionSource::Live)
        ->and(array_column($payload->data['items'], 'id'))->toBe([$recent->uuid, $old->uuid, $undated->uuid])
        ->and($payload->data['items'][0])->toMatchArray([
            'kind' => 'tv',
            'icon' => MediaMentionKind::Tv->icon(),
            'published_on' => '2026-10-01',
            'piece_lang' => 'fr',
        ]);

    expect(presentMediaMentions(['limit' => 1])->data['items'])->toHaveCount(1);
});

it('keeps only safe links', function (): void {
    MediaMention::factory()->create(['url' => 'javascript:alert(1)', 'published_on' => '2026-02-01']);
    MediaMention::factory()->create(['url' => 'https://news.example.test/a', 'published_on' => '2026-01-01']);

    $items = presentMediaMentions()->data['items'];

    expect($items[0]['url'])->toBeNull()
        ->and($items[1]['url'])->toBe('https://news.example.test/a');
});

it('falls back to the demo mentions, never linked, in showcase environments only', function (): void {
    ContentFixtures::showcaseMode();

    $payload = presentMediaMentions(['limit' => 24], Locale::Fr);
    $dates = array_column($payload->data['items'], 'published_on');
    $sorted = $dates;
    rsort($sorted);

    expect($payload->source)->toBe(SectionSource::Showcase)
        ->and($payload->data['items'])->toHaveCount(count(ShowcaseRepository::read(ShowcaseDataset::MediaMentions)))
        ->and(array_filter(array_column($payload->data['items'], 'url')))->toBe([])
        ->and($dates)->toBe($sorted)
        ->and($payload->data['items'][0]['outlet'])->not->toMatch('/\p{Arabic}/u');
});

it('maps every outlet type of the showcase vocabulary, web to online', function (string $type): void {
    expect(MediaMentionsPresenter::kindFromShowcase($type))->toBeInstanceOf(MediaMentionKind::class);
})->with(ShowcaseRepository::ENUM_FIELDS['media-mentions']['outlet_type']);

it('maps the demo outlet types to their kinds', function (): void {
    expect(MediaMentionsPresenter::kindFromShowcase('web'))->toBe(MediaMentionKind::Online)
        ->and(MediaMentionsPresenter::kindFromShowcase('tv'))->toBe(MediaMentionKind::Tv)
        ->and(MediaMentionsPresenter::kindFromShowcase('radio'))->toBe(MediaMentionKind::Radio)
        ->and(MediaMentionsPresenter::kindFromShowcase('press'))->toBe(MediaMentionKind::Press);
});

it('is empty in production without published mentions', function (): void {
    ContentFixtures::productionMode();
    MediaMention::factory()->unpublished()->create();

    expect(presentMediaMentions()->source)->toBe(SectionSource::Empty);
});
