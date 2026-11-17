<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `app_troubleshooting` (/app): fixes for common installation and sign-in problems (question and answer pairs,
 * rendered as an accordion). Items without both a question and an answer are left out.
 *
 * Payload `data`: array{items: list<array{key: string, question: string, question_lang?: string, answer: string, answer_lang?: string}>}
 */
class AppTroubleshootingPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $items = [];
        $stored = $section->contentValue('items');

        foreach (is_array($stored) ? array_values($stored) : [] as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $question = $context->localized($item['question'] ?? null);
            $answer = $context->localized($item['answer'] ?? null);

            if ($question === null || $answer === null) {
                continue;
            }

            $entry = ['key' => 'issue-'.($index + 1)];
            StoryTimelinePresenter::put($entry, 'question', $question);
            StoryTimelinePresenter::put($entry, 'answer', $answer);
            $items[] = $entry;
        }

        return $items === [] ? null : SectionPayload::static(['items' => $items]);
    }
}
