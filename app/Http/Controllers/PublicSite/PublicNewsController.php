<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicSite;

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use App\Support\Campus\CampusParticipation;
use App\Support\News\NewsSeo;
use App\Support\News\PublicNews;
use App\Support\PublicSite\LocalizedUrl;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public news pages `/news` and `/news/{slug}` in the three locales (Phase 8 contract §8.3, ADR P8-F): published
 * articles only (drafts, scheduled and trashed articles are 404; everything is 404 while the `news` module is off), category filter, featured first, paginated; the
 * article shows its sanitized body and up to three related articles of its category. The payload never depends on
 * the viewer.
 */
class PublicNewsController extends Controller
{
    public const string FEATURE = 'news';

    public function index(Request $request, PublicNews $news, NewsSeo $seo): Response
    {
        abort_unless(CampusParticipation::featureOn(self::FEATURE), 404);

        $locale = $this->locale();
        $category = NewsCategory::tryFrom((string) $request->query('category', ''));
        $paginator = $news->paginate($category, (int) config('asr.news.per_page', 12));

        return Inertia::render('news/Index', [
            'articles' => $paginator->getCollection()->map(fn (NewsPost $post): array => $news->card($post, $locale))->values()->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'prev_url' => $paginator->previousPageUrl(),
                'next_url' => $paginator->nextPageUrl(),
            ],
            'categories' => NewsCategory::options(),
            'category' => $category?->value,
            'seo' => $seo->index($locale)->toArray(),
        ]);
    }

    public function show(string $slug, PublicNews $news, NewsSeo $seo): Response
    {
        abort_unless(CampusParticipation::featureOn(self::FEATURE), 404);

        $post = $news->findBySlug($slug);

        abort_if($post === null, 404);

        $locale = $this->locale();

        return Inertia::render('news/Show', [
            'article' => $news->article($post, $locale),
            'related' => $news->related($post, (int) config('asr.news.related', 3))
                ->map(fn (NewsPost $related): array => $news->card($related, $locale))
                ->values()
                ->all(),
            'indexUrl' => LocalizedUrl::route('news.index', [], $locale),
            'seo' => $seo->article($post, $locale)->toArray(),
        ]);
    }

    private function locale(): Locale
    {
        return Locale::tryFrom(app()->getLocale()) ?? Locale::default();
    }
}
