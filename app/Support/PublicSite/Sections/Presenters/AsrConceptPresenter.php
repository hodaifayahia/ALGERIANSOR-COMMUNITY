<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `asr_concept` (/about): Algerian Social Responsibility explained simply, the `programme_concept` paragraphs of the
 * company profile (contract §3.2). Returns null when no paragraph has a filled title.
 *
 * Payload `data`: array{items: list<array{key: string, title: string, title_lang?: string, text: string|null, text_lang?: string}>}
 */
class AsrConceptPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $items = [];
        $stored = CompanyProfileSettings::valueOrDefault('programme_concept');

        foreach (is_array($stored) ? array_values($stored) : [] as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->localized($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $entry = ['key' => 'concept-'.($index + 1)];
            StoryTimelinePresenter::put($entry, 'title', $title);
            StoryTimelinePresenter::put($entry, 'text', $context->localized($item['text'] ?? null));
            $items[] = $entry;
        }

        return $items === [] ? null : SectionPayload::static(['items' => $items]);
    }
}
