<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Modules;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The ten pillars of the programme (contract §3.2 `pillars`, #1 §8.7). A pillar whose module is not available yet
 * (`Modules::available()`) is flagged `available: false` and gets no link (its page does not exist yet); a pillar
 * without a module (`feature_flag` null, e.g. affiliated members → /impact) keeps its link.
 */
final class PillarsPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload|null `data`: array{items: list<array{key: string, code: string|null, icon: string, name: string, value: string|null, value_lang?: string, href: string|null, available: bool}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $items = [];

        foreach ((array) $section->contentValue('items', []) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = $context->text($item['name'] ?? null);

            if ($name === null) {
                continue;
            }

            $flag = is_string($item['feature_flag'] ?? null) && $item['feature_flag'] !== '' ? $item['feature_flag'] : null;
            $available = $flag === null || Modules::available($flag);
            $value = $context->localized($item['value'] ?? null);

            $built = [
                'key' => is_string($item['key'] ?? null) ? $item['key'] : 'pillar_'.$index,
                'code' => is_string($item['code'] ?? null) && $item['code'] !== '' ? $item['code'] : null,
                'icon' => is_string($item['icon'] ?? null) && $item['icon'] !== '' ? $item['icon'] : 'circle-help',
                'name' => $name,
                'value' => $value['text'] ?? null,
                'href' => $available ? $context->href(is_string($item['href'] ?? null) ? $item['href'] : null) : null,
                'available' => $available,
            ];

            if (($value['lang'] ?? null) !== null) {
                $built['value_lang'] = $value['lang'];
            }

            $items[] = $built;
        }

        return $items === [] ? null : SectionPayload::static(['items' => $items]);
    }
}
