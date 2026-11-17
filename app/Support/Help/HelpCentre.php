<?php

namespace App\Support\Help;

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Enums\Role;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\Search\SearchTerm;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use LogicException;
use RuntimeException;

/**
 * The help centre (Phase 11 contract §6.5, ADR-131): guide cards, Markdown documents rendered server-side, the
 * quick-start sheets and the search. Content is versioned Markdown under `resources/help/{locale}/`; titles, summaries
 * and keywords live in `lang/*\/help.php`. Never reads tenant data and never queries the database.
 *
 * Rendering: GitHub-flavoured Markdown with raw HTML stripped and unsafe links dropped, then one DOM pass that gives
 * h2/h3 unique ids, localizes internal links and opens external links in a new tab without referrer. Each rendering
 * is cached forever under a key that contains the file's modification time, so editing a file refreshes it.
 *
 * @phpstan-type GuideCard array{key: string, slug: string, kind: 'role'|'topic', title: string, summary: string, roles: list<string>, url: string, print_url: string|null}
 * @phpstan-type TocEntry array{id: string, text: string, level: int}
 * @phpstan-type Rendering array{html: string, text: string, toc: list<TocEntry>, updated_at: string}
 */
final class HelpCentre
{
    private const string CACHE_VERSION = 'v1';

    private ?string $basePath = null;

    /**
     * Reads the Markdown files from another directory (same `{locale}/{slug}.md` layout). For tests only, e.g. a
     * fixture under `storage/framework/testing/help`; null restores `resources/help`.
     */
    public function usePath(?string $path): self
    {
        $this->basePath = $path === null ? null : rtrim($path, '/');

        return $this;
    }

    /**
     * Every guide card, role guides first, in enum order.
     *
     * @return list<GuideCard>
     */
    public function guides(Locale $locale): array
    {
        return array_map(
            fn (HelpGuide $guide): array => $this->card($guide, $locale),
            [...HelpGuide::roleGuides(), ...HelpGuide::topics()],
        );
    }

    /**
     * @return GuideCard
     */
    public function card(HelpGuide $guide, Locale $locale): array
    {
        $params = ['guide' => $guide->slug()];

        return [
            'key' => $guide->value,
            'slug' => $guide->slug(),
            'kind' => $guide->isRole() ? 'role' : 'topic',
            'title' => $this->text("help.guides.{$guide->value}.title", $locale),
            'summary' => $this->text("help.guides.{$guide->value}.summary", $locale),
            'roles' => array_map(static fn (Role $role): string => $role->value, $guide->roles()),
            'url' => LocalizedUrl::route('help.show', $params, $locale),
            'print_url' => $guide->hasPrintSheet() ? LocalizedUrl::route('help.print', $params, $locale) : null,
        ];
    }

    /**
     * The rendered guide: sanitised HTML, normalized plain text (for the search) and the file's modification date.
     *
     * @return array{html: string, text: string, updated_at: string}
     *
     * @throws RuntimeException when the guide's file is missing in that locale
     */
    public function document(HelpGuide $guide, Locale $locale): array
    {
        $rendering = $this->render($this->guidePath($guide, $locale), $locale);

        return ['html' => $rendering['html'], 'text' => $rendering['text'], 'updated_at' => $rendering['updated_at']];
    }

    /**
     * The table of contents of a guide (its h2/h3 headings with their ids).
     *
     * @return list<TocEntry>
     *
     * @throws RuntimeException when the guide's file is missing in that locale
     */
    public function toc(HelpGuide $guide, Locale $locale): array
    {
        return $this->render($this->guidePath($guide, $locale), $locale)['toc'];
    }

    /**
     * Up to `$limit` other guides that share at least one role with this one (role guides first, enum order).
     *
     * @return list<GuideCard>
     */
    public function related(HelpGuide $guide, Locale $locale, int $limit = 4): array
    {
        $roles = $guide->roles();
        $related = array_filter(
            [...HelpGuide::roleGuides(), ...HelpGuide::topics()],
            static fn (HelpGuide $other): bool => $other !== $guide && array_intersect(
                array_map(static fn (Role $role): string => $role->value, $other->roles()),
                array_map(static fn (Role $role): string => $role->value, $roles),
            ) !== [],
        );

        // A role guide relates to topics; a topic relates to other topics before the role guides.
        usort($related, static fn (HelpGuide $a, HelpGuide $b): int => (int) $a->isRole() <=> (int) $b->isRole());

        return array_map(fn (HelpGuide $other): array => $this->card($other, $locale), array_slice($related, 0, $limit));
    }

    /**
     * The quick-start sheet of a role guide as HTML (same converter as the guides).
     *
     * @throws LogicException for a topic guide
     * @throws RuntimeException when the file is missing in that locale
     */
    public function quickStart(HelpGuide $role, Locale $locale): string
    {
        if (! $role->isRole()) {
            throw new LogicException("Help guide [{$role->value}] has no quick-start sheet.");
        }

        $path = $this->basePath === null
            ? $role->quickStartFile($locale)
            : "{$this->basePath}/{$locale->value}/quick-start/{$role->slug()}.md";

        return $this->render($path, $locale)['html'];
    }

    /**
     * Guides whose title, summary, keywords and body contain every word of the query (Arabic-normalized). Ranked by
     * title hits, then keyword hits, then the rest, enum order within a rank. Short or empty queries find nothing.
     *
     * @return list<GuideCard>
     */
    public function search(?string $query, Locale $locale): array
    {
        $normalized = self::normalize((string) $query);

        if (mb_strlen($normalized) < SearchTerm::minLength()) {
            return [];
        }

        $words = explode(' ', $normalized);
        $ranked = [];

        foreach ([...HelpGuide::roleGuides(), ...HelpGuide::topics()] as $position => $guide) {
            $title = self::normalize($this->text("help.guides.{$guide->value}.title", $locale));
            $keywords = self::normalize($this->text("help.guides.{$guide->value}.keywords", $locale));
            $summary = self::normalize($this->text("help.guides.{$guide->value}.summary", $locale));

            try {
                $body = $this->document($guide, $locale)['text'];
            } catch (RuntimeException) {
                $body = '';
            }

            $haystack = "{$title} {$summary} {$keywords} {$body}";

            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    continue 2;
                }
            }

            $rank = match (true) {
                self::containsAny($title, $words) => 0,
                self::containsAny($keywords, $words) => 1,
                default => 2,
            };

            $ranked[] = ['rank' => $rank, 'position' => $position, 'guide' => $guide];
        }

        usort($ranked, static fn (array $a, array $b): int => [$a['rank'], $a['position']] <=> [$b['rank'], $b['position']]);

        $max = (int) config('asr.help.search_max_results', 20);

        return array_map(
            fn (array $hit): array => $this->card($hit['guide'], $locale),
            array_slice($ranked, 0, max(1, $max)),
        );
    }

    /**
     * Search normalization of query and haystack: lower case, no Arabic diacritics or tatweel, unified alef/yaa/taa
     * marbuta, single spaces.
     */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);
        $text = strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @param  list<string>  $words
     */
    private static function containsAny(string $haystack, array $words): bool
    {
        foreach ($words as $word) {
            if (str_contains($haystack, $word)) {
                return true;
            }
        }

        return false;
    }

    private function guidePath(HelpGuide $guide, Locale $locale): string
    {
        return $this->basePath === null
            ? $guide->file($locale)
            : "{$this->basePath}/{$locale->value}/{$guide->slug()}.md";
    }

    /**
     * @return Rendering
     */
    private function render(string $path, Locale $locale): array
    {
        clearstatcache(true, $path);

        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("Help file [{$path}] is missing.");
        }

        $modifiedAt = (int) filemtime($path);
        $key = sprintf('help:%s:%s:%d:%s', $locale->value, basename($path, '.md'), $modifiedAt, substr(md5(self::CACHE_VERSION.$path), 0, 12));

        /** @var Rendering */
        return Cache::rememberForever($key, fn (): array => $this->convert((string) file_get_contents($path), $modifiedAt, $locale));
    }

    /**
     * @return Rendering
     */
    private function convert(string $markdown, int $modifiedAt, Locale $locale): array
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 10,
        ]);

        $html = (string) $converter->convert($markdown);
        $document = HTMLDocument::createFromString('<!DOCTYPE html><html><body>'.$html.'</body></html>', LIBXML_NOERROR, 'UTF-8');
        $body = $document->body;

        if ($body === null) {
            throw new RuntimeException('Help document could not be parsed.');
        }

        $toc = [];
        $usedIds = [];

        foreach ($document->querySelectorAll('h2, h3') as $index => $heading) {
            /** @var Element $heading */
            $text = trim((string) preg_replace('/\s+/u', ' ', (string) $heading->textContent));
            $base = Str::slug($text, '-', null);
            $base = $base === '' ? 'section-'.($index + 1) : $base;
            $id = $base;
            $counter = 2;

            while (isset($usedIds[$id])) {
                $id = $base.'-'.$counter++;
            }

            $usedIds[$id] = true;
            $heading->setAttribute('id', $id);
            $toc[] = ['id' => $id, 'text' => $text, 'level' => $heading->localName === 'h2' ? 2 : 3];
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        foreach ($document->querySelectorAll('a[href]') as $link) {
            /** @var Element $link */
            $href = trim((string) $link->getAttribute('href'));
            $host = parse_url($href, PHP_URL_HOST);

            if (is_string($host) && $host !== '' && $host !== $appHost) {
                $link->setAttribute('rel', 'noopener noreferrer');
                $link->setAttribute('target', '_blank');
            } elseif (str_starts_with($href, '/') && ! str_starts_with($href, '//')) {
                $link->setAttribute('href', LocalizedUrl::localizeHref($href, $locale));
            }
        }

        return [
            'html' => trim($body->innerHTML),
            'text' => self::normalize((string) $body->textContent),
            'toc' => $toc,
            'updated_at' => Carbon::createFromTimestamp($modifiedAt)->toIso8601String(),
        ];
    }

    private function text(string $key, Locale $locale): string
    {
        $text = __($key, [], $locale->value);

        return is_string($text) ? $text : $key;
    }
}
