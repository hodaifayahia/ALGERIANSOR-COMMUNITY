<?php

namespace App\Http\Controllers\Help;

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Http\Controllers\Controller;
use App\Support\Help\HelpCentre;
use App\Support\Help\HelpSeo;
use App\Support\PublicSite\LocalizedUrl;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Public help centre `/help` and `/help/{guide}` in the three locales (Phase 11 contract §8, ADR-131). `?q=` searches
 * the guides (a GET read like `news.index`: an invalid or too long query is ignored, no Form Request).
 */
class HelpController extends Controller
{
    public function index(Request $request, HelpCentre $help, HelpSeo $seo): Response
    {
        $locale = $this->locale();
        $query = $this->query($request);

        return Inertia::render('help/Index', [
            'guides' => $help->guides($locale),
            'query' => $query,
            'results' => $query === null ? null : $help->search($query, $locale),
            'seo' => $seo->index($locale)->toArray(),
        ]);
    }

    public function show(HelpCentre $help, HelpSeo $seo, string $guide): Response
    {
        $helpGuide = HelpGuide::fromSlug($guide);

        if ($helpGuide === null) {
            abort(404);
        }

        $locale = $this->locale();
        $card = $help->card($helpGuide, $locale);

        try {
            $document = $help->document($helpGuide, $locale);
            $toc = $help->toc($helpGuide, $locale);
        } catch (RuntimeException) {
            abort(404);
        }

        return Inertia::render('help/Show', [
            'guide' => [...$card, 'html' => $document['html'], 'updated_at' => $document['updated_at']],
            'toc' => $toc,
            'related' => $help->related($helpGuide, $locale),
            'indexUrl' => LocalizedUrl::route('help.index', [], $locale),
            'seo' => $seo->guide($helpGuide, $card, $locale)->toArray(),
        ]);
    }

    private function locale(): Locale
    {
        return Locale::tryFrom(app()->getLocale()) ?? Locale::default();
    }

    private function query(Request $request): ?string
    {
        $raw = $request->query('q');

        if (! is_string($raw) || mb_strlen($raw) > (int) config('asr.help.query_max_length', 100)) {
            return null;
        }

        $query = trim($raw);

        return $query === '' ? null : $query;
    }
}
