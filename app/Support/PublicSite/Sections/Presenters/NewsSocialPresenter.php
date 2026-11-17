<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\ShowcaseDataset;
use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Featured\FeaturedContent;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\PublicSiteMode;
use App\Support\PublicSite\SafeUrl;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\Showcase\ShowcaseRepository;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * `news_social` (Phase 3 contract §3.2, §3.4): the latest news, the newsletter sign-up and the social links.
 *
 * News come from the `news_social.news` FeaturedContent slot first (the news module, Phase 9), then from the FICTIONAL
 * showcase dataset `news.json` in the showcase environments only; showcase items never link anywhere. The latest video
 * is the manual `featured_video_url` of the company profile (no YouTube API call, P3-G), rendered only through
 * VideoFacade. Social links come from CompanyProfile::social() (safe URLs only).
 *
 * Source: live (module news), showcase (demo news) or empty (no news: the component shows the news empty state next to
 * the newsletter form and the social links).
 */
final class NewsSocialPresenter implements SectionPresenter
{
    public const int DEFAULT_LIMIT = 3;

    public const int MAX_LIMIT = 6;

    /**
     * @return SectionPayload data: array{news: list<array{key: string, title: string, excerpt: string|null, excerpt_lang: string|null, published_at: string|null, author: string|null, image: array<string, mixed>|null, url: string|null}>, newsletter_heading: string|null, newsletter_intro: string|null, newsletter_pending_days: int, social_heading: string|null, social_intro: string|null, social: list<array{network: string, url: string}>, video: array{url: string, id: string}|null}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $limit = max(1, min(self::MAX_LIMIT, (int) $section->option('news_limit', self::DEFAULT_LIMIT)));

        $live = $this->liveNews($context, $limit);
        $showcase = $live === [] ? $this->showcaseNews($context, $limit) : [];

        $data = [
            'news' => $live !== [] ? $live : $showcase,
            'newsletter_heading' => $context->text($section->contentValue('newsletter_heading')),
            'newsletter_intro' => $context->text($section->contentValue('newsletter_intro')),
            'newsletter_pending_days' => (int) config('asr.privacy.newsletter_pending_days'),
            'social_heading' => $context->text($section->contentValue('social_heading')),
            'social_intro' => $context->text($section->contentValue('social_intro')),
            'social' => CompanyProfile::social(),
            'video' => (bool) $section->option('show_latest_video', true) ? $this->video() : null,
        ];

        return match (true) {
            $live !== [] => SectionPayload::live($data),
            $showcase !== [] => SectionPayload::showcase($data),
            default => SectionPayload::empty($data),
        };
    }

    /**
     * News items of the news module (FeaturedContent), with their URLs made safe.
     *
     * @return list<array{key: string, title: string, excerpt: string|null, excerpt_lang: string|null, published_at: string|null, author: string|null, image: array<string, mixed>|null, url: string|null}>
     */
    private function liveNews(SectionContext $context, int $limit): array
    {
        $items = [];

        foreach ($context->featured()->items(FeaturedContent::NEWS, $context->locale->value, $limit) as $index => $item) {
            $title = $context->text($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $excerpt = $context->localized($item['excerpt'] ?? null);
            $image = $item['image'] ?? null;

            $items[] = [
                'key' => is_string($item['key'] ?? null) ? $item['key'] : 'news-'.$index,
                'title' => $title,
                'excerpt' => $excerpt['text'] ?? null,
                'excerpt_lang' => $excerpt['lang'] ?? null,
                'published_at' => $this->isoDate($item['published_at'] ?? null),
                'author' => $context->text($item['author'] ?? null),
                'image' => is_array($image) ? $image : null,
                'url' => is_string($item['url'] ?? null) ? $context->href($item['url']) : null,
            ];
        }

        return $items;
    }

    /**
     * Demo news of `news.json` (showcase environments only), newest first, never linked.
     *
     * @return list<array{key: string, title: string, excerpt: string|null, excerpt_lang: string|null, published_at: string|null, author: string|null, image: array<string, mixed>|null, url: string|null}>
     */
    private function showcaseNews(SectionContext $context, int $limit): array
    {
        if (! PublicSiteMode::showcaseEnabled()) {
            return [];
        }

        $news = $context->showcase()->items(ShowcaseDataset::News);

        usort($news, fn (array $a, array $b): int => (int) ($a['published_days_ago'] ?? 0) <=> (int) ($b['published_days_ago'] ?? 0));

        $items = [];

        foreach ($news as $item) {
            $title = $context->text($item['title'] ?? null);

            if ($title === null || ! is_string($item['slug'] ?? null)) {
                continue;
            }

            $excerpt = $context->localized($item['excerpt'] ?? null);
            $image = $item['image'] ?? null;

            $items[] = [
                'key' => $item['slug'],
                'title' => $title,
                'excerpt' => $excerpt['text'] ?? null,
                'excerpt_lang' => $excerpt['lang'] ?? null,
                'published_at' => ShowcaseRepository::dateFromOffset(-abs((int) ($item['published_days_ago'] ?? 0)))->toIso8601String(),
                'author' => $context->text($item['author'] ?? null),
                'image' => is_string($image) && in_array($image, ShowcaseRepository::IMAGE_KEYS, true)
                    ? $context->image('placeholder.'.$image, $title)
                    : null,
                'url' => null,
            ];

            if (count($items) >= $limit) {
                break;
            }
        }

        return $items;
    }

    /**
     * The latest video set by hand in the company profile, as a YouTube watch URL (VideoFacade loads the
     * privacy-enhanced player only after a click), or null.
     *
     * @return array{url: string, id: string}|null
     */
    private function video(): ?array
    {
        $url = CompanyProfileSettings::valueOrDefault('featured_video_url');

        if (! is_string($url) || Placeholder::contains($url)) {
            return null;
        }

        $id = SafeUrl::youtubeId($url);

        return $id === null ? null : ['url' => 'https://www.youtube.com/watch?v='.$id, 'id' => $id];
    }

    private function isoDate(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toIso8601String();
        } catch (Throwable) {
            return null;
        }
    }
}
