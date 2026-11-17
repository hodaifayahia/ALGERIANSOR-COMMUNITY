<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\Cause;
use App\Models\PageSection;
use App\Support\PublicSite\LocalizedValue;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * Concrete examples for an audience page (contract §3.2 `use_cases`): illustration (site image key), icon, the
 * related cause (its translated short name, read from the causes table; shared causes and the primary institution's
 * own causes alike, unscoped because the build runs unrestricted, rule R1), title and text.
 */
final class UseCasesPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{items: list<array{key: string, icon: string, image: array<string, mixed>|null, cause: array{slug: string, name: string}|null, title: string, text: string|null, text_lang?: string}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $raw = array_values(array_filter((array) $section->contentValue('items', []), is_array(...)));
        $causes = $this->causes($raw, $context->locale->value);
        $items = [];

        foreach ($raw as $index => $item) {
            $title = $context->text($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $image = is_string($item['image'] ?? null) && SiteImageCatalog::has($item['image']) ? $item['image'] : null;
            $slug = is_string($item['cause'] ?? null) ? $item['cause'] : null;
            $text = $context->localized($item['text'] ?? null);

            $built = [
                'key' => is_string($item['key'] ?? null) ? $item['key'] : 'use_case_'.$index,
                'icon' => is_string($item['icon'] ?? null) && $item['icon'] !== '' ? $item['icon'] : 'sparkles',
                'image' => $image !== null ? $context->image($image) : null,
                'cause' => $slug !== null && isset($causes[$slug]) ? ['slug' => $slug, 'name' => $causes[$slug]] : null,
                'title' => $title,
                'text' => $text['text'] ?? null,
            ];

            if (($text['lang'] ?? null) !== null) {
                $built['text_lang'] = $text['lang'];
            }

            $items[] = $built;
        }

        return $items === [] ? null : SectionPayload::static(['items' => $items]);
    }

    /**
     * Cause names by slug (short name, else name) for the slugs used by the items.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, string>
     */
    private function causes(array $items, string $locale): array
    {
        $slugs = array_values(array_unique(array_filter(array_column($items, 'cause'), is_string(...))));

        if ($slugs === []) {
            return [];
        }

        $names = [];

        foreach (Cause::withoutInstitutionScope()->whereIn('slug', $slugs)->where('is_active', true)->get() as $cause) {
            foreach (['short_name', 'name'] as $attribute) {
                $name = LocalizedValue::resolve($cause->getTranslations($attribute), $locale);

                if (is_string($name) && trim($name) !== '') {
                    $names[$cause->slug] = $name;

                    break;
                }
            }
        }

        return $names;
    }
}
