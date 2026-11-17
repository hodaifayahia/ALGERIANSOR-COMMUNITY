<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\FaqCategory;
use App\Enums\PublicPageKey;
use App\Models\FaqItem;
use App\Models\PageSection;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The FAQ section (contract §3.2): published questions of the categories chosen in `options.categories` (null or empty
 * = every category), grouped by category in the enum's order, each group anchored `faq-<category>`. Answers are
 * limited Markdown rendered by SafeMarkdown only. There is no showcase dataset: without a published question the
 * section is empty.
 */
final class FaqPresenter implements SectionPresenter
{
    /**
     * @return SectionPayload `data`: array{
     *                        groups: list<array{category: string, anchor: string, items: list<array{id: string, question: string, question_lang: string|null, answer_html: string, answer_lang: string|null}>}>,
     *                        more_href: string|null
     *                        }
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $categories = $this->categories($section->option('categories'));

        $query = FaqItem::query()->published();

        if ($categories !== null) {
            $query->whereIn('category', array_map(static fn (FaqCategory $category): string => $category->value, $categories));
        }

        $items = $query->ordered()->get();

        $groups = [];

        foreach ($items as $item) {
            $question = $context->localized($item->getTranslations('question'));
            $answer = $context->localized($item->getTranslations('answer'));
            $answerHtml = $answer === null ? null : $context->markdown($item->getTranslations('answer'));

            if ($question === null || $answerHtml === null) {
                continue;
            }

            $category = $item->category;

            $groups[$category->value] ??= [
                'category' => $category->value,
                'anchor' => $category->anchor(),
                'items' => [],
            ];

            $groups[$category->value]['items'][] = [
                'id' => $item->uuid,
                'question' => $question['text'],
                'question_lang' => $question['lang'],
                'answer_html' => $answerHtml,
                'answer_lang' => $answer['lang'] ?? null,
            ];
        }

        $data = [
            'groups' => array_values($groups),
            'more_href' => $this->moreHref($section, $context),
        ];

        return $data['groups'] === [] ? SectionPayload::empty($data) : SectionPayload::live($data);
    }

    /**
     * The categories to show, or null for every category. Unknown values are ignored.
     *
     * @return list<FaqCategory>|null
     */
    private function categories(mixed $option): ?array
    {
        if (! is_array($option) || $option === []) {
            return null;
        }

        $categories = [];

        foreach ($option as $value) {
            $category = is_string($value) ? FaqCategory::tryFrom($value) : null;

            if ($category !== null) {
                $categories[] = $category;
            }
        }

        return $categories === [] ? null : $categories;
    }

    /**
     * "Did not find your answer? Write to us" points to the contact page, except on the contact page itself.
     */
    private function moreHref(PageSection $section, SectionContext $context): ?string
    {
        if (! (bool) $section->option('show_more_link', true) || $context->page === PublicPageKey::Contact) {
            return null;
        }

        return $context->href('/'.PublicPageKey::Contact->path());
    }
}
