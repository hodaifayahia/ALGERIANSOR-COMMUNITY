<?php

namespace App\Support\PublicSite;

use App\Enums\Locale;
use App\Enums\PublicPageKey;
use App\Enums\SectionEmptyBehaviour;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionRegistry;
use App\Support\PublicSite\Seo\SeoBuilder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Builds the props of a public page (contract §4.5): its key, its sections (presenter payloads, §3.5) and its SEO
 * metadata.
 *
 * Rule R1: the whole build runs unrestricted, because the result is cached and shown to every visitor (a cache
 * miss triggered by a signed-in member of institution B must not publish B-only data). Non-preview builds are cached
 * per content version, page, locale and hero variant; previews are never cached, render hidden sections (flagged)
 * and add admin hints to empty or hidden ones.
 */
class PublicPageBuilder
{
    public function __construct(
        protected SectionRegistry $registry,
        protected SeoBuilder $seo,
    ) {}

    /**
     * @return array{pageKey: string, sections: list<array<string, mixed>>, seo: array<string, mixed>}
     */
    public function build(PublicPageKey $key, Locale $locale, string $variant = 'a', bool $preview = false): array
    {
        $variant = in_array($variant, ['a', 'b'], true) ? $variant : 'a';
        $compute = fn (): array => CurrentInstitution::instance()->runUnrestricted(
            fn (): array => $this->compute($key, $locale, $variant, $preview),
        );

        if ($preview) {
            return self::withObjectData($compute());
        }

        return self::withObjectData(Cache::remember(
            self::cacheKey($key, $locale, $variant),
            (int) config('asr.public_site.page_cache_seconds', 300),
            $compute,
        ));
    }

    /**
     * Turns the empty `data` of each section into an object, so it reaches the client as `{}` rather than `[]`.
     *
     * This runs after the cache: the cached array holds scalars and arrays only, because the database and Redis
     * stores unserialize with `cache.serializable_classes` = false and would give a cached `stdClass` back as
     * `__PHP_Incomplete_Class`.
     *
     * @param  array{pageKey: string, sections: list<array<string, mixed>>, seo: array<string, mixed>}  $build
     * @return array{pageKey: string, sections: list<array<string, mixed>>, seo: array<string, mixed>}
     */
    protected static function withObjectData(array $build): array
    {
        $build['sections'] = array_map(
            function (array $section): array {
                if (($section['data'] ?? null) === []) {
                    $section['data'] = new \stdClass;
                }

                return $section;
            },
            $build['sections'],
        );

        return $build;
    }

    public static function cacheKey(PublicPageKey $key, Locale $locale, string $variant): string
    {
        return 'asr.public_page.'.ContentVersion::current().".{$key->value}.{$locale->value}.{$variant}";
    }

    /**
     * Whether the page row allows indexing (true when the row is missing: the default of the column).
     */
    public function isIndexable(PublicPageKey $key): bool
    {
        return CurrentInstitution::instance()->runUnrestricted(function () use ($key): bool {
            $value = PublicPage::query()->where('key', $key->value)->value('is_indexable');

            return $value === null || (bool) $value;
        });
    }

    /**
     * @return array{pageKey: string, sections: list<array<string, mixed>>, seo: array<string, mixed>}
     */
    protected function compute(PublicPageKey $key, Locale $locale, string $variant, bool $preview): array
    {
        $page = $this->page($key);
        $context = new SectionContext($key, $locale, $variant, $preview);
        $sections = [];

        foreach ($page->exists ? $page->sections : [] as $section) {
            if (! $preview && ! $section->is_visible) {
                continue;
            }

            $built = $this->section($section, $context);

            if ($built !== null) {
                $sections[] = $built;
            }
        }

        return [
            'pageKey' => $key->value,
            'sections' => $sections,
            'seo' => $this->seo->forPage($page, $sections, $locale)->toArray(),
        ];
    }

    /**
     * The page row with its sections and their media; an unsaved page when the row is missing (an unseeded database
     * renders an empty page instead of failing).
     */
    protected function page(PublicPageKey $key): PublicPage
    {
        $page = PublicPage::query()->with('sections.media')->where('key', $key->value)->first();

        return $page ?? (new PublicPage)->forceFill(['key' => $key, 'is_indexable' => true]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function section(PageSection $section, SectionContext $context): ?array
    {
        $payload = $this->present($section, $context);

        if ($payload === null && ! $context->preview) {
            return null;
        }

        $payload ??= SectionPayload::empty();

        if ($payload->isEmpty() && $section->empty_behaviour === SectionEmptyBehaviour::Hide && ! $context->preview) {
            return null;
        }

        $locale = $context->locale->value;
        $heading = $context->localized($section->getTranslations('heading'));
        $intro = $context->localized($section->getTranslations('intro'));

        $built = [
            'id' => $section->uuid,
            'type' => $section->type->value,
            'anchor' => $section->anchor,
            'eyebrow' => $context->text($section->contentValue('eyebrow')),
            'heading' => $heading['text'] ?? null,
        ];

        if (($heading['lang'] ?? null) !== null) {
            $built['heading_lang'] = $heading['lang'];
        }

        $built['intro'] = $intro['text'] ?? null;

        if (($intro['lang'] ?? null) !== null) {
            $built['intro_lang'] = $intro['lang'];
        }

        $built += [
            'source' => $payload->source->value,
            'empty_behaviour' => $section->empty_behaviour->value,
            'data' => $payload->data,
        ];

        if ($context->preview) {
            if (! $section->is_visible) {
                $built['hidden'] = true;
            }

            if (! $section->is_visible || $payload->isEmpty()) {
                $built['admin_hint'] = (string) __('website.hints.'.$section->type->value, [], $locale);
                $built['admin_url'] = $this->registry->adminUrl($section->type);
            }
        }

        return $built;
    }

    /**
     * The presenter's payload. A failing presenter drops its section in production (reported), so one broken section
     * never takes the page down; it fails loudly in debug mode.
     */
    protected function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        try {
            return $this->registry->presenterFor($section->type)->present($section, $context);
        } catch (Throwable $exception) {
            if (config('app.debug')) {
                throw $exception;
            }

            report($exception);

            return null;
        }
    }
}
