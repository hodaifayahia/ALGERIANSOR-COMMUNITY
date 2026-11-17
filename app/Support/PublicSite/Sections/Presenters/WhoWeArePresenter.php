<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\PublicPageKey;
use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * "Who we are" (contract §3.2 `who_we_are`): ALGERIANSOR COMMUNITY's tagline, summary, mission, vision, values and
 * founding story, all read from the company profile CMS (owner decision 0.3.7: never typed in code). Unfilled
 * placeholders are stripped outside the placeholder environments; long texts carry `<key>_lang` when they fell back
 * to another locale.
 */
final class WhoWeArePresenter implements SectionPresenter
{
    /**
     * Long-form company texts (CompanyProfileSettings property => payload key).
     *
     * @var array<string, string>
     */
    private const array LONG_TEXTS = [
        'company_summary' => 'summary',
        'company_mission' => 'mission',
        'company_vision' => 'vision',
        'company_founding_story' => 'founding_story',
    ];

    /**
     * Null when none of the company texts or values is filled (nothing true to show).
     *
     * @return SectionPayload|null `data`: array{mission_label: string|null, vision_label: string|null, values_heading: string|null, story_heading: string|null, about_link: string|null, about_href: string|null, company_name: string|null, tagline: string|null, founding_year: int|null, summary: string|null, summary_lang?: string, mission: string|null, mission_lang?: string, vision: string|null, vision_lang?: string, founding_story: string|null, founding_story_lang?: string, values: list<array{icon: string, title: string, description: string|null}>}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $data = [];

        foreach (['mission_label', 'vision_label', 'values_heading', 'story_heading', 'about_link'] as $key) {
            $data[$key] = $context->text($section->contentValue($key));
        }

        $data['about_href'] = $context->page === PublicPageKey::About ? null : $context->href('/about');
        $data['company_name'] = $context->text(CompanyProfileSettings::valueOrDefault('company_name'));
        $data['tagline'] = $context->text(CompanyProfileSettings::valueOrDefault('company_tagline'));

        $year = CompanyProfileSettings::valueOrDefault('company_founding_year');
        $data['founding_year'] = is_numeric($year) && (int) $year > 1900 ? (int) $year : null;

        $hasContent = false;

        foreach (self::LONG_TEXTS as $property => $key) {
            $text = $context->localized(CompanyProfileSettings::valueOrDefault($property));
            $data[$key] = $text['text'] ?? null;

            if (($text['lang'] ?? null) !== null) {
                $data["{$key}_lang"] = $text['lang'];
            }

            $hasContent = $hasContent || $data[$key] !== null;
        }

        $data['values'] = $this->values($context);

        if (! $hasContent && $data['values'] === []) {
            return null;
        }

        return SectionPayload::static($data);
    }

    /**
     * @return list<array{icon: string, title: string, description: string|null}>
     */
    private function values(SectionContext $context): array
    {
        $values = [];

        foreach ($context->items(CompanyProfileSettings::valueOrDefault('company_values')) as $item) {
            $title = is_string($item['title'] ?? null) ? trim($item['title']) : '';

            if ($title === '') {
                continue;
            }

            $values[] = [
                'icon' => is_string($item['icon'] ?? null) && $item['icon'] !== '' ? $item['icon'] : 'sparkles',
                'title' => $title,
                'description' => is_string($item['description'] ?? null) && trim($item['description']) !== '' ? $item['description'] : null,
            ];
        }

        return array_slice($values, 0, 5);
    }
}
