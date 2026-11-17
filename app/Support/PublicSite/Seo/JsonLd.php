<?php

namespace App\Support\PublicSite\Seo;

use App\Enums\FaqCategory;
use App\Enums\LegalPageKey;
use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionType;
use App\Models\AppRelease;
use App\Models\FaqItem;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Settings\GeneralSettings;
use App\Support\Brand\BrandAssets;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\Placeholder;
use App\Support\PublicSite\SafeMarkdown;
use App\Support\PublicSite\SafeUrl;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/**
 * schema.org JSON-LD of the public pages (contract §5.3).
 *
 * Rules: a property is never emitted when its value is null, empty or still holds a `[TO FILL` placeholder (clean());
 * no fact is invented (no `parentOrganization`, no founding date until it is filled); showcase data is never marked
 * up (only database records are read). FAQPage markup appears only on the canonical page of each FAQ category, so no
 * question is marked up twice. Builders compute unrestricted (rule R1): their output is cached with the page build.
 */
class JsonLd
{
    public const string CONTEXT = 'https://schema.org';

    public const int ENCODING = JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /**
     * JSON text of `{"@context": "https://schema.org", "@graph": [...]}` (safe inside a script tag: `<` and `>` are
     * escaped), or null when no node is left.
     *
     * @param  list<array<string, mixed>|null>  $nodes
     */
    public function graph(array $nodes): ?string
    {
        $nodes = array_values(array_filter(array_map(fn (?array $node): ?array => $node === null ? null : $this->clean($node), $nodes)));

        if ($nodes === []) {
            return null;
        }

        $json = json_encode(['@context' => self::CONTEXT, '@graph' => $nodes], self::ENCODING);

        return $json === false ? null : $json;
    }

    /**
     * Every node of a builder page: the company, the university, the site, the page, its breadcrumbs, the FAQ of the
     * categories whose canonical page this is, and the Android app on /app when a release is published.
     */
    public function forPage(PublicPage $page, Locale $locale, string $title, ?string $description): ?string
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($page, $locale, $title, $description): ?string {
            $key = $page->key;
            $release = $key === PublicPageKey::App ? AppRelease::current() : null;

            return $this->graph([
                $this->organization($locale),
                $this->educationalOrganization($locale),
                $this->webSite($locale),
                $this->webPage($page, $locale, $title, $description),
                $this->breadcrumbs($key, $locale),
                $this->faqPage($this->faqItemsFor($page), $locale, LocalizedUrl::page($key, $locale)),
                $release === null ? null : $this->mobileApplication($release, $locale),
            ]);
        });
    }

    /**
     * Nodes of a legal page (company, university, site, page, breadcrumbs).
     */
    public function forLegal(LegalPageKey $key, Locale $locale, string $title, ?string $description): ?string
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($key, $locale, $title, $description): ?string {
            $url = LocalizedUrl::legal($key, $locale);

            return $this->graph([
                $this->organization($locale),
                $this->educationalOrganization($locale),
                $this->webSite($locale),
                [
                    '@type' => 'WebPage',
                    '@id' => $url.'#webpage',
                    'url' => $url,
                    'name' => $title,
                    'description' => $description,
                    'inLanguage' => $locale->value,
                    'isPartOf' => ['@id' => $this->webSiteId()],
                    'breadcrumb' => ['@id' => $url.'#breadcrumb'],
                ],
                $this->breadcrumbList($url, $locale, [[__('seo.legal.'.$key->value.'.title', [], $locale->value), $url]]),
            ]);
        });
    }

    /**
     * ALGERIANSOR COMMUNITY (CompanyProfileSettings): name, Arabic name, website, logo, social profiles, contact e-mail
     * and founding year, each only when filled. Null when the company name itself is not filled.
     *
     * @return array<string, mixed>|null
     */
    public function organization(Locale $locale): ?array
    {
        $name = $this->filled(CompanyProfile::text('company_name', $locale->value));

        if ($name === null) {
            return null;
        }

        $website = $this->httpUrl(CompanyProfile::value('company_website'));
        $year = CompanyProfile::value('company_founding_year');
        $email = CompanyProfile::contact($locale->value)['email'];

        return [
            '@type' => 'Organization',
            '@id' => $this->organizationId(),
            'name' => $name,
            'alternateName' => $this->filled(CompanyProfile::value('company_name_ar')),
            'url' => $website,
            'logo' => asset(BrandAssets::LOGO_PNG),
            'sameAs' => array_values(array_filter(array_map(
                fn (array $link): ?string => $this->httpUrl($link['url']),
                CompanyProfile::social(),
            ))),
            'contactPoint' => $email === null ? null : [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => $email,
                'availableLanguage' => ['ar', 'fr', 'en'],
            ],
            'foundingDate' => is_numeric($year) && (int) $year > 1900 ? (string) (int) $year : null,
        ];
    }

    /**
     * The University of Ghardaïa from the Phase 2 primary institution: name, short name, website when filled, logo
     * once uploaded and the lead faculty of the partnership as `department`.
     *
     * @return array<string, mixed>
     */
    public function educationalOrganization(Locale $locale): array
    {
        $university = CompanyProfile::university($locale->value);
        $faculty = CompanyProfile::leadFaculty($locale->value);

        return [
            '@type' => 'CollegeOrUniversity',
            '@id' => $this->universityId(),
            'name' => $university['name'],
            'alternateName' => $university['short_name'] !== $university['name'] ? $university['short_name'] : null,
            'url' => $university['url'],
            'logo' => $university['logo'],
            'department' => $faculty === null ? null : [
                '@type' => 'EducationalOrganization',
                'name' => $faculty['name'],
                'alternateName' => $faculty['short_name'] !== $faculty['name'] ? $faculty['short_name'] : null,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function webSite(Locale $locale): array
    {
        $name = $this->filled(GeneralSettings::translatedOrDefault('site_name', $locale->value))
            ?? $this->filled(CompanyProfile::text('programme_name', $locale->value))
            ?? (string) config('app.name');

        return [
            '@type' => 'WebSite',
            '@id' => $this->webSiteId(),
            'url' => LocalizedUrl::page(PublicPageKey::Home, $locale),
            'name' => $name,
            'inLanguage' => $locale->value,
            'publisher' => ['@id' => $this->universityId()],
        ];
    }

    /**
     * The page (type from PublicPageKey::schemaType()) with its visible sections' SEO summaries as `hasPart`.
     *
     * @return array<string, mixed>
     */
    public function webPage(PublicPage $page, Locale $locale, string $title, ?string $description): array
    {
        $url = LocalizedUrl::page($page->key, $locale);
        $parts = [];

        foreach ($this->visibleSections($page) as $section) {
            $summary = $this->translation($section->getTranslations('seo_summary'), $locale);

            if ($summary === null) {
                continue;
            }

            $parts[] = [
                '@type' => 'WebPageElement',
                'name' => $this->translation($section->getTranslations('heading'), $locale),
                'description' => $summary,
                'url' => $section->anchor !== null && $section->anchor !== '' ? $url.'#'.$section->anchor : null,
            ];
        }

        return [
            '@type' => $page->key->schemaType(),
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $description,
            'inLanguage' => $locale->value,
            'isPartOf' => ['@id' => $this->webSiteId()],
            'about' => ['@id' => $this->universityId()],
            'breadcrumb' => ['@id' => $url.'#breadcrumb'],
            'hasPart' => $parts,
        ];
    }

    /**
     * Home › page (home alone for the home page).
     *
     * @return array<string, mixed>
     */
    public function breadcrumbs(PublicPageKey $key, Locale $locale): array
    {
        $url = LocalizedUrl::page($key, $locale);
        $items = [[__('seo.pages.home', [], $locale->value), LocalizedUrl::page(PublicPageKey::Home, $locale)]];

        if ($key !== PublicPageKey::Home) {
            $items = [[__('seo.pages.'.$key->value, [], $locale->value), $url]];
        }

        return $this->breadcrumbList($url, $locale, $items);
    }

    /**
     * FAQPage of the given items (published questions with their answer as plain text); null without items.
     *
     * @param  Collection<int, FaqItem>  $items
     * @return array<string, mixed>|null
     */
    public function faqPage(Collection $items, Locale $locale, ?string $pageUrl = null): ?array
    {
        $questions = [];

        foreach ($items as $item) {
            $question = $this->translation($item->getTranslations('question'), $locale);
            $answer = $this->translation($item->getTranslations('answer'), $locale);

            if ($question === null || $answer === null) {
                continue;
            }

            $text = trim(html_entity_decode(strip_tags((string) SafeMarkdown::render($answer)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            if ($text === '') {
                continue;
            }

            $questions[] = [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $text],
            ];
        }

        if ($questions === []) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            '@id' => $pageUrl === null ? null : $pageUrl.'#faq',
            'inLanguage' => $locale->value,
            'mainEntity' => $questions,
        ];
    }

    /**
     * The published FAQ items marked up on a page: the categories shown by its visible FAQ sections (all when a section
     * names none) whose canonical page is this page.
     *
     * @return Collection<int, FaqItem>
     */
    public function faqItemsFor(PublicPage $page): Collection
    {
        $categories = [];

        foreach ($this->visibleSections($page) as $section) {
            if ($section->type !== SectionType::Faq) {
                continue;
            }

            $chosen = $section->option('categories');
            $chosen = is_array($chosen) && $chosen !== [] ? $chosen : array_map(fn (FaqCategory $c): string => $c->value, FaqCategory::cases());

            foreach ($chosen as $value) {
                $category = is_string($value) ? FaqCategory::tryFrom($value) : null;

                if ($category !== null && $category->canonicalPage() === $page->key) {
                    $categories[$category->value] = $category->value;
                }
            }
        }

        if ($categories === []) {
            return new Collection;
        }

        return FaqItem::query()->published()->whereIn('category', array_values($categories))->ordered()->get();
    }

    /**
     * The Android app (only on /app with a current release).
     *
     * @return array<string, mixed>
     */
    public function mobileApplication(AppRelease $release, Locale $locale): array
    {
        $name = $this->filled(GeneralSettings::translatedOrDefault('site_short_name', $locale->value)) ?? (string) config('app.name');

        return [
            '@type' => 'MobileApplication',
            '@id' => LocalizedUrl::page(PublicPageKey::App, $locale).'#app',
            'name' => $name,
            'operatingSystem' => 'Android '.$release->min_android.'+',
            'applicationCategory' => 'EducationalApplication',
            'softwareVersion' => $release->version_name,
            'fileSize' => $release->size_bytes === null ? null : Number::fileSize($release->size_bytes, precision: 1),
            'downloadUrl' => route('app.download'),
            'datePublished' => $release->published_at?->toDateString(),
            'inLanguage' => ['ar', 'fr', 'en'],
            'publisher' => ['@id' => $this->universityId()],
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'DZD'],
        ];
    }

    /**
     * An event (wired by the events module, Phase 7).
     *
     * @param  array{name?: string|null, description?: string|null, url?: string|null, image?: string|null, starts_at?: CarbonInterface|string|null, ends_at?: CarbonInterface|string|null, location?: string|null, address?: string|null, online?: bool, cancelled?: bool}  $event
     * @return array<string, mixed>|null
     */
    public function event(array $event): ?array
    {
        $name = $this->filled($event['name'] ?? null);
        $start = $this->date($event['starts_at'] ?? null, withTime: true);

        if ($name === null || $start === null) {
            return null;
        }

        $online = (bool) ($event['online'] ?? false);
        $url = $this->httpUrl($event['url'] ?? null);

        return $this->clean([
            '@type' => 'Event',
            'name' => $name,
            'description' => $this->filled($event['description'] ?? null),
            'url' => $url,
            'image' => $this->httpUrl($event['image'] ?? null),
            'startDate' => $start,
            'endDate' => $this->date($event['ends_at'] ?? null, withTime: true),
            'eventStatus' => 'https://schema.org/'.(($event['cancelled'] ?? false) ? 'EventCancelled' : 'EventScheduled'),
            'eventAttendanceMode' => 'https://schema.org/'.($online ? 'OnlineEventAttendanceMode' : 'OfflineEventAttendanceMode'),
            'location' => $online
                ? ['@type' => 'VirtualLocation', 'url' => $url]
                : [
                    '@type' => 'Place',
                    'name' => $this->filled($event['location'] ?? null),
                    'address' => $this->filled($event['address'] ?? null),
                ],
            'organizer' => ['@id' => $this->universityId()],
        ]);
    }

    /**
     * A news article (wired by the news module, Phase 9).
     *
     * @param  array{headline?: string|null, description?: string|null, url?: string|null, image?: string|null, published_at?: CarbonInterface|string|null, updated_at?: CarbonInterface|string|null, author?: string|null, locale?: string|null}  $article
     * @return array<string, mixed>|null
     */
    public function newsArticle(array $article): ?array
    {
        $headline = $this->filled($article['headline'] ?? null);
        $published = $this->date($article['published_at'] ?? null, withTime: true);

        if ($headline === null || $published === null) {
            return null;
        }

        $author = $this->filled($article['author'] ?? null);

        return $this->clean([
            '@type' => 'NewsArticle',
            'headline' => mb_substr($headline, 0, 110),
            'description' => $this->filled($article['description'] ?? null),
            'url' => $this->httpUrl($article['url'] ?? null),
            'mainEntityOfPage' => $this->httpUrl($article['url'] ?? null),
            'image' => $this->httpUrl($article['image'] ?? null),
            'datePublished' => $published,
            'dateModified' => $this->date($article['updated_at'] ?? null, withTime: true) ?? $published,
            'inLanguage' => $this->filled($article['locale'] ?? null),
            'author' => $author === null ? ['@id' => $this->universityId()] : ['@type' => 'Person', 'name' => $author],
            'publisher' => ['@id' => $this->universityId()],
        ]);
    }

    /**
     * Removes null, empty and placeholder values recursively (a node is never published with a `[TO FILL` text).
     *
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>|null
     */
    public function clean(array $node): ?array
    {
        $clean = [];

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $value = $this->clean($value);
            } elseif (is_string($value)) {
                $value = trim($value);
                $value = $value === '' || Placeholder::contains($value) ? null : $value;
            }

            if ($value === null || $value === []) {
                continue;
            }

            $clean[$key] = $value;
        }

        if ($clean === [] || (array_keys($clean) === ['@type'])) {
            return null;
        }

        return array_is_list($node) ? array_values($clean) : $clean;
    }

    public function organizationId(): string
    {
        return LocalizedUrl::page(PublicPageKey::Home, Locale::Ar).'#organization';
    }

    public function universityId(): string
    {
        return LocalizedUrl::page(PublicPageKey::Home, Locale::Ar).'#university';
    }

    public function webSiteId(): string
    {
        return LocalizedUrl::page(PublicPageKey::Home, Locale::Ar).'#website';
    }

    /**
     * @param  list<array{0: string, 1: string}>  $items  name and URL of each level after the home page
     * @return array<string, mixed>
     */
    protected function breadcrumbList(string $pageUrl, Locale $locale, array $items): array
    {
        $home = LocalizedUrl::page(PublicPageKey::Home, $locale);
        $levels = [[__('seo.pages.home', [], $locale->value), $home]];

        foreach ($items as $item) {
            if ($item[1] !== $home) {
                $levels[] = $item;
            }
        }

        $elements = [];

        foreach ($levels as $position => [$name, $url]) {
            $elements[] = ['@type' => 'ListItem', 'position' => $position + 1, 'name' => $name, 'item' => $url];
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl.'#breadcrumb',
            'itemListElement' => $elements,
        ];
    }

    /**
     * @return Collection<int, PageSection>
     */
    protected function visibleSections(PublicPage $page): Collection
    {
        if (! $page->exists) {
            return new Collection;
        }

        return $page->relationLoaded('sections')
            ? $page->sections->where('is_visible', true)->values()
            : $page->visibleSections()->get();
    }

    /**
     * A translation of the locale only (never another locale's text), without placeholders.
     */
    protected function translation(mixed $translations, Locale $locale): ?string
    {
        $value = is_array($translations) ? ($translations[$locale->value] ?? null) : $translations;

        return $this->filled(is_string($value) ? $value : null);
    }

    protected function filled(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = LocalizedValue::resolve($value, app()->getLocale());
        }

        if (! is_string($value) || trim($value) === '' || Placeholder::contains($value)) {
            return null;
        }

        return trim($value);
    }

    protected function httpUrl(mixed $value): ?string
    {
        $url = is_string($value) && ! Placeholder::contains($value) ? SafeUrl::from(trim($value)) : null;

        return $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }

    protected function date(mixed $value, bool $withTime = false): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $withTime ? $value->toIso8601String() : $value->toDateString();
        }

        return $this->filled($value);
    }
}
