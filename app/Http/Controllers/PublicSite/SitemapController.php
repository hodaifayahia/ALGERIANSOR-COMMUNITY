<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Http\Controllers\Controller;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\ContentVersion;
use App\Support\PublicSite\LocalizedUrl;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * `GET /sitemap.xml` (`sitemap`; contract §5.5): every indexable section-builder page and every legal page in the three
 * locales, each with its hreflang alternates (ar, fr, en, x-default), last modification (the latest `updated_at` of the
 * page and its sections; the notice date for legal pages), change frequency and priority. The fact sheet and utility
 * pages are excluded. Built unrestricted (rule R1) and cached for an hour per content version.
 */
class SitemapController extends Controller
{
    public const string CACHE_PREFIX = 'asr.sitemap.';

    public const int CACHE_SECONDS = 3600;

    public function __invoke(): Response
    {
        $xml = Cache::remember(
            self::CACHE_PREFIX.ContentVersion::current().'.'.md5((string) config('app.url')),
            self::CACHE_SECONDS,
            fn (): string => CurrentInstitution::instance()->runUnrestricted(fn (): string => $this->build()),
        );

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    protected function build(): string
    {
        $entries = [];
        $pages = PublicPage::query()->get()->keyBy(fn (PublicPage $page): string => $page->key->value);
        $sectionDates = PageSection::query()
            ->selectRaw('public_page_id, max(updated_at) as latest')
            ->groupBy('public_page_id')
            ->pluck('latest', 'public_page_id');

        foreach (PublicPageKey::cases() as $key) {
            $page = $pages->get($key->value);

            if ($page !== null && ! $page->is_indexable) {
                continue;
            }

            $dates = array_filter([$page?->updated_at?->toImmutable(), $this->date($page === null ? null : $sectionDates->get($page->id))]);
            $lastModified = $dates === [] ? null : max($dates);

            $entries[] = [
                'route' => $key->routeName(),
                'lastmod' => $lastModified,
                'changefreq' => $key->changeFrequency(),
                'priority' => $key->sitemapPriority(),
            ];
        }

        $policyDate = $this->date(config('asr.privacy.policy_updated_at'));

        foreach (LegalPageKey::cases() as $key) {
            $entries[] = [
                'route' => $key->routeName(),
                'lastmod' => $key === LegalPageKey::Terms ? null : $policyDate,
                'changefreq' => 'yearly',
                'priority' => '0.3',
            ];
        }

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">',
        ];

        foreach ($entries as $entry) {
            $alternates = LocalizedUrl::alternates($entry['route']);

            foreach (Locale::cases() as $locale) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>'.$this->escape($alternates[$locale->value]).'</loc>';

                foreach ($alternates as $hreflang => $href) {
                    $lines[] = sprintf('    <xhtml:link rel="alternate" hreflang="%s" href="%s"/>', $this->escape((string) $hreflang), $this->escape($href));
                }

                if ($entry['lastmod'] !== null) {
                    $lines[] = '    <lastmod>'.$entry['lastmod']->toAtomString().'</lastmod>';
                }

                $lines[] = '    <changefreq>'.$entry['changefreq'].'</changefreq>';
                $lines[] = '    <priority>'.$entry['priority'].'</priority>';
                $lines[] = '  </url>';
            }
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    protected function date(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value);
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
