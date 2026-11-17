<?php

namespace Tests\Feature\PublicSite\Engagement\Support;

use App\Support\PublicSite\Featured\FeaturedContentProvider;

/**
 * Stands for the news module (Phase 9) in the `news_social.news` FeaturedContent slot: one item translated in French
 * with an Arabic-only excerpt and a site link, one with an unsafe link.
 */
final class FakeNewsProvider implements FeaturedContentProvider
{
    public function items(string $locale, int $limit): array
    {
        return [
            [
                'key' => 'live-1',
                'title' => ['ar' => 'خبر حي', 'fr' => 'Actualité réelle'],
                'excerpt' => ['ar' => 'ملخص بالعربية'],
                'published_at' => '2026-11-10',
                'url' => '/about',
            ],
            ['key' => 'live-2', 'title' => ['ar' => 'خبر آخر'], 'url' => 'javascript:alert(1)'],
        ];
    }
}
