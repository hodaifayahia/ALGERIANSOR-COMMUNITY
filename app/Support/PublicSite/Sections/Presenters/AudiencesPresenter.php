<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;
use App\Support\PublicSite\SiteImageCatalog;

/**
 * "Made for you" (contract §3.2 `audiences`): one card per audience with its value, image (swappable site image),
 * call to action and "learn more" link. Hrefs pass `SectionContext::href()` (unsafe values become null, public pages
 * get the locale prefix).
 */
final class AudiencesPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{cards: list<array{key: string, icon: string, image: array<string, mixed>|null, title: string, value: string|null, value_lang?: string, cta: string|null, cta_href: string|null, more_href: string|null}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $cards = [];

        foreach ((array) $section->contentValue('cards', []) as $index => $card) {
            if (! is_array($card)) {
                continue;
            }

            $title = $context->text($card['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $image = is_string($card['image'] ?? null) && SiteImageCatalog::has($card['image']) ? $card['image'] : null;
            $value = $context->localized($card['value'] ?? null);
            $built = [
                'key' => is_string($card['key'] ?? null) ? $card['key'] : 'card_'.$index,
                'icon' => is_string($card['icon'] ?? null) && $card['icon'] !== '' ? $card['icon'] : 'users',
                'image' => $image !== null ? $context->image($image) : null,
                'title' => $title,
                'value' => $value['text'] ?? null,
                'cta' => $context->text($card['cta'] ?? null),
                'cta_href' => $context->href(is_string($card['cta_href'] ?? null) ? $card['cta_href'] : null),
                'more_href' => $context->href(is_string($card['more_href'] ?? null) ? $card['more_href'] : null),
            ];

            if (($value['lang'] ?? null) !== null) {
                $built['value_lang'] = $value['lang'];
            }

            $cards[] = $built;
        }

        return $cards === [] ? null : SectionPayload::static(['cards' => $cards]);
    }
}
