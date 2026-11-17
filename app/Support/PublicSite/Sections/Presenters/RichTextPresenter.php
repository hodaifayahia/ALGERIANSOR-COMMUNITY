<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * Free text (contract §3.2 `rich_text`, the only repeatable type): the translatable Markdown body rendered only
 * through `SafeMarkdown` (raw HTML stripped, unsafe links removed); the component prints this HTML and nothing else
 * with v-html.
 */
final class RichTextPresenter implements SectionPresenter
{
    /**
     * Null when the body is empty (or an unfilled placeholder outside the placeholder environments).
     *
     * @return SectionPayload|null `data`: array{html: string, lang?: string}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $raw = $section->contentValue('body');
        $html = $context->markdown($raw);

        if ($html === null || trim(strip_tags($html)) === '') {
            return null;
        }

        $data = ['html' => $html];
        $lang = $context->localized($raw)['lang'] ?? null;

        if ($lang !== null) {
            $data['lang'] = $lang;
        }

        return SectionPayload::static($data);
    }
}
