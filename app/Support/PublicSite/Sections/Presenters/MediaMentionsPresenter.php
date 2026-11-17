<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\MediaMentionKind;
use App\Enums\ShowcaseDataset;
use App\Models\MediaMention;
use App\Models\PageSection;
use App\Support\PublicSite\ImageSource;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Showcase\ShowcaseRepository;

/**
 * "In the media" (contract §3.2): the latest published media mentions (`options.limit`, default 6); without any, the
 * fictional showcase dataset media-mentions.json in the showcase environments only (never links: the demo outlets do
 * not exist), else an empty payload. Showcase outlet types are mapped here (tv, radio, press, web → Online), never by
 * `tryFrom` on raw JSON (§2.1).
 */
final class MediaMentionsPresenter implements SectionPresenter
{
    public const int DEFAULT_LIMIT = 6;

    public const int MAX_LIMIT = 24;

    /**
     * @return SectionPayload `data`: array{items: list<array{
     *                        id: string, kind: string, icon: string, outlet: string, outlet_lang: string|null, title: string,
     *                        title_lang: string|null, piece_lang: string|null, url: string|null, published_on: string|null,
     *                        logo: array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null
     *                        }>}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $limit = $this->limit($section->option('limit'));
        $items = $this->live($context, $limit);

        if ($items !== []) {
            return SectionPayload::live(['items' => $items]);
        }

        $items = $this->showcase($context, $limit);

        if ($items !== []) {
            return SectionPayload::showcase(['items' => $items]);
        }

        return SectionPayload::empty(['items' => []]);
    }

    /**
     * Maps an `outlet_type` of the showcase dataset (ShowcaseRepository::ENUM_FIELDS) to a kind.
     */
    public static function kindFromShowcase(string $outletType): MediaMentionKind
    {
        return match ($outletType) {
            'tv' => MediaMentionKind::Tv,
            'radio' => MediaMentionKind::Radio,
            'web' => MediaMentionKind::Online,
            'podcast' => MediaMentionKind::Podcast,
            default => MediaMentionKind::Press,
        };
    }

    private function limit(mixed $option): int
    {
        $limit = is_numeric($option) ? (int) $option : self::DEFAULT_LIMIT;

        return max(1, min(self::MAX_LIMIT, $limit));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function live(SectionContext $context, int $limit): array
    {
        $mentions = MediaMention::query()
            ->published()
            ->latestFirst()
            ->with('media')
            ->limit($limit)
            ->get();

        $items = [];

        foreach ($mentions as $mention) {
            $outlet = $context->localized($mention->getTranslations('outlet'));
            $title = $context->localized($mention->getTranslations('title'));

            if ($outlet === null || $title === null) {
                continue;
            }

            $items[] = [
                'id' => $mention->uuid,
                'kind' => $mention->kind->value,
                'icon' => $mention->kind->icon(),
                'outlet' => $outlet['text'],
                'outlet_lang' => $outlet['lang'],
                'title' => $title['text'],
                'title_lang' => $title['lang'],
                'piece_lang' => $mention->language?->value,
                'url' => $context->href($mention->url),
                'published_on' => $mention->published_on?->toDateString(),
                'logo' => $this->logo($mention),
            ];
        }

        return $items;
    }

    /**
     * @return array{src: string|null, webp_srcset: string|null, avif_srcset: string|null, width: int|null, height: int|null, alt: string}|null
     */
    private function logo(MediaMention $mention): ?array
    {
        $media = $mention->getFirstMedia(MediaMention::OUTLET_LOGO_COLLECTION);

        if ($media === null) {
            return null;
        }

        $image = ImageSource::fromMedia($media, '');

        return $image->src === null ? null : $image->toArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function showcase(SectionContext $context, int $limit): array
    {
        $items = [];

        foreach ($context->showcase()->items(ShowcaseDataset::MediaMentions) as $item) {
            $outlet = $context->localized($item['outlet_name'] ?? null);
            $title = $context->localized($item['title'] ?? null);

            if ($outlet === null || $title === null) {
                continue;
            }

            $kind = self::kindFromShowcase(is_string($item['outlet_type'] ?? null) ? $item['outlet_type'] : '');
            $daysAgo = is_numeric($item['days_ago'] ?? null) ? (int) $item['days_ago'] : 0;

            $items[] = [
                'id' => 'showcase-'.(is_string($item['slug'] ?? null) ? $item['slug'] : (string) count($items)),
                'kind' => $kind->value,
                'icon' => $kind->icon(),
                'outlet' => $outlet['text'],
                'outlet_lang' => $outlet['lang'],
                'title' => $title['text'],
                'title_lang' => $title['lang'],
                'piece_lang' => null,
                'url' => null,
                'published_on' => ShowcaseRepository::dateFromOffset(-$daysAgo)->toDateString(),
                'logo' => null,
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp((string) $b['published_on'], (string) $a['published_on']));

        return array_slice($items, 0, $limit);
    }
}
