<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\ShowcaseDataset;
use App\Models\PageSection;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * "Right now" (contract §3.2 `featured_now`): upcoming events, open opportunities and the latest impact story.
 *
 * Live data first: the `FeaturedContent` slots `featured_now.events|opportunities|story`, filled by the module
 * phases (7, 10, 12). Their providers return items of the shapes documented on present() (`url` optional, passed
 * through `SectionContext::href()`). When no slot has live items and showcase is enabled (local, demo), the FICTIONAL
 * datasets events.json, initiatives.json (status `open`) and impact-stories.json are used, without links (their
 * pages do not exist, §3.4). Live and demo items are never mixed in one payload.
 */
final class FeaturedNowPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload `data`: array{events: list<array{key: string, title: string, summary: string|null, date: string|null, venue_type: string|null, venue: string|null, spots_left: int|null, image: array<string, mixed>|null, url: string|null}>, opportunities: list<array{key: string, title: string, summary: string|null, deadline: string|null, location: string|null, spots_left: int|null, image: array<string, mixed>|null, url: string|null}>, story: array{key: string, title: string, summary: string|null, quote: string|null, author_role: string|null, metrics: list<array{label: string, value: int}>, image: array<string, mixed>|null, url: string|null}|null, show: array{events: bool, opportunities: bool, story: bool}, join_href: string|null}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $show = [
            'events' => (bool) $section->option('show_events', true),
            'opportunities' => (bool) $section->option('show_opportunities', true),
            'story' => (bool) $section->option('show_story', true),
        ];
        $limit = max(1, min(6, (int) $section->option('limit', 3)));
        $base = ['show' => $show, 'join_href' => $context->href('/register')];

        $live = $this->live($show, $limit, $context);

        if ($live !== null) {
            return SectionPayload::live([...$live, ...$base]);
        }

        $showcase = $this->showcase($show, $limit, $context);

        if ($showcase !== null) {
            return SectionPayload::showcase([...$showcase, ...$base]);
        }

        return SectionPayload::empty(['events' => [], 'opportunities' => [], 'story' => null, ...$base]);
    }

    /**
     * Items of the registered providers, or null when no slot has any.
     *
     * @param  array{events: bool, opportunities: bool, story: bool}  $show
     * @return array{events: list<array<string, mixed>>, opportunities: list<array<string, mixed>>, story: array<string, mixed>|null}|null
     */
    private function live(array $show, int $limit, SectionContext $context): ?array
    {
        $featured = $context->featured();
        $locale = $context->locale->value;

        $events = $show['events'] ? $this->normalise($featured->items(FeaturedContent::EVENTS, $locale, $limit), $context) : [];
        $opportunities = $show['opportunities'] ? $this->normalise($featured->items(FeaturedContent::OPPORTUNITIES, $locale, $limit), $context) : [];
        $story = $show['story'] ? ($this->normalise($featured->items(FeaturedContent::STORY, $locale, 1), $context)[0] ?? null) : null;

        if ($events === [] && $opportunities === [] && $story === null) {
            return null;
        }

        return ['events' => $events, 'opportunities' => $opportunities, 'story' => $story];
    }

    /**
     * Provider items with their translatable leaves resolved, a title, and a safe `url`.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function normalise(array $items, SectionContext $context): array
    {
        $normalised = [];

        foreach ($context->items($items) as $index => $item) {
            if (! is_string($item['title'] ?? null) || trim($item['title']) === '') {
                continue;
            }

            $item['key'] = is_scalar($item['key'] ?? null) ? (string) $item['key'] : 'item_'.$index;
            $item['url'] = $context->href(is_string($item['url'] ?? null) ? $item['url'] : null);
            $normalised[] = $item;
        }

        return $normalised;
    }

    /**
     * Demo items of the showcase datasets, or null when there are none (showcase disabled or no matching item).
     *
     * @param  array{events: bool, opportunities: bool, story: bool}  $show
     * @return array{events: list<array<string, mixed>>, opportunities: list<array<string, mixed>>, story: array<string, mixed>|null}|null
     */
    private function showcase(array $show, int $limit, SectionContext $context): ?array
    {
        $repository = $context->showcase();
        $locale = $context->locale->value;

        $events = $show['events'] ? $this->showcaseEvents($repository, $limit, $locale, $context) : [];
        $opportunities = $show['opportunities'] ? $this->showcaseOpportunities($repository, $limit, $locale, $context) : [];
        $story = $show['story'] ? $this->showcaseStory($repository, $locale, $context) : null;

        if ($events === [] && $opportunities === [] && $story === null) {
            return null;
        }

        return ['events' => $events, 'opportunities' => $opportunities, 'story' => $story];
    }

    /**
     * Upcoming demo events, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    private function showcaseEvents(ShowcaseRepository $repository, int $limit, string $locale, SectionContext $context): array
    {
        $items = array_filter($repository->items(ShowcaseDataset::Events), static fn (array $item): bool => (int) ($item['starts_in_days'] ?? -1) >= 0);
        usort($items, static fn (array $a, array $b): int => (int) $a['starts_in_days'] <=> (int) $b['starts_in_days']);
        $events = [];

        foreach (array_slice($items, 0, $limit) as $item) {
            $title = $this->string($item['title'] ?? null, $locale);

            if ($title === null) {
                continue;
            }

            $capacity = (int) ($item['capacity'] ?? 0);
            $venue = is_array($item['venue'] ?? null) ? $item['venue'] : [];

            $events[] = [
                'key' => (string) ($item['slug'] ?? count($events)),
                'title' => $title,
                'summary' => $this->string($item['summary'] ?? null, $locale),
                'date' => ShowcaseRepository::dateFromOffset((int) $item['starts_in_days'])->toIso8601String(),
                'venue_type' => is_string($venue['type'] ?? null) ? $venue['type'] : null,
                'venue' => $this->string($venue['name'] ?? null, $locale),
                'spots_left' => $capacity > 0 ? max(0, $capacity - (int) ($item['registered'] ?? 0)) : null,
                'image' => $this->image($item['image'] ?? null, $context),
                'url' => null,
            ];
        }

        return $events;
    }

    /**
     * Demo initiatives still open to volunteers, soonest first.
     *
     * @return list<array<string, mixed>>
     */
    private function showcaseOpportunities(ShowcaseRepository $repository, int $limit, string $locale, SectionContext $context): array
    {
        $items = array_filter($repository->items(ShowcaseDataset::Initiatives), static fn (array $item): bool => ($item['status'] ?? null) === 'open');
        usort($items, static fn (array $a, array $b): int => (int) ($a['starts_in_days'] ?? 0) <=> (int) ($b['starts_in_days'] ?? 0));
        $opportunities = [];

        foreach (array_slice($items, 0, $limit) as $item) {
            $title = $this->string($item['title'] ?? null, $locale);

            if ($title === null) {
                continue;
            }

            $needed = (int) ($item['volunteers_needed'] ?? 0);

            $opportunities[] = [
                'key' => (string) ($item['slug'] ?? count($opportunities)),
                'title' => $title,
                'summary' => $this->string($item['summary'] ?? null, $locale),
                'deadline' => ShowcaseRepository::dateFromOffset((int) ($item['starts_in_days'] ?? 0))->toIso8601String(),
                'location' => $this->string($item['location'] ?? null, $locale),
                'spots_left' => $needed > 0 ? max(0, $needed - (int) ($item['volunteers_joined'] ?? 0)) : null,
                'image' => $this->image($item['image'] ?? null, $context),
                'url' => null,
            ];
        }

        return $opportunities;
    }

    /**
     * The first demo impact story.
     *
     * @return array<string, mixed>|null
     */
    private function showcaseStory(ShowcaseRepository $repository, string $locale, SectionContext $context): ?array
    {
        foreach ($repository->items(ShowcaseDataset::ImpactStories) as $item) {
            $title = $this->string($item['title'] ?? null, $locale);

            if ($title === null) {
                continue;
            }

            $metrics = [];

            foreach (is_array($item['metrics'] ?? null) ? $item['metrics'] : [] as $metric) {
                $label = is_array($metric) ? $this->string($metric['label'] ?? null, $locale) : null;

                if ($label !== null && is_numeric($metric['value'] ?? null)) {
                    $metrics[] = ['label' => $label, 'value' => (int) $metric['value']];
                }
            }

            $testimony = is_array($item['testimony'] ?? null) ? $item['testimony'] : [];

            return [
                'key' => (string) ($item['slug'] ?? 'story'),
                'title' => $title,
                'summary' => $this->string($item['summary'] ?? null, $locale),
                'quote' => $this->string($testimony['quote'] ?? null, $locale),
                'author_role' => $this->string($testimony['author_role'] ?? null, $locale),
                'metrics' => array_slice($metrics, 0, 4),
                'image' => $this->image($item['image'] ?? null, $context),
                'url' => null,
            ];
        }

        return null;
    }

    private function string(mixed $value, string $locale): ?string
    {
        $resolved = LocalizedValue::resolve($value, $locale);

        return is_string($resolved) && trim($resolved) !== '' ? $resolved : null;
    }

    /**
     * The `placeholder.<name>` site image of a showcase item.
     *
     * @return array<string, mixed>|null
     */
    private function image(mixed $name, SectionContext $context): ?array
    {
        if (! is_string($name) || ! SiteImageCatalog::has('placeholder.'.$name)) {
            return null;
        }

        return $context->image('placeholder.'.$name);
    }
}
