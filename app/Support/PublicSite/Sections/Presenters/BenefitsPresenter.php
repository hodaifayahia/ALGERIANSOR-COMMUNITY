<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * What taking part brings an audience (contract §3.2 `benefits`): icon, title and text per benefit.
 */
final class BenefitsPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{items: list<array{key: string, icon: string, title: string, text: string|null, text_lang?: string}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $items = [];

        foreach ((array) $section->contentValue('items', []) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->text($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $text = $context->localized($item['text'] ?? null);
            $built = [
                'key' => is_string($item['key'] ?? null) ? $item['key'] : 'benefit_'.$index,
                'icon' => is_string($item['icon'] ?? null) && $item['icon'] !== '' ? $item['icon'] : 'badge-check',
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
}
