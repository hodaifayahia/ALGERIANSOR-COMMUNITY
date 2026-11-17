<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\IconCatalog;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `mission_vision_values` (/about): the company's mission, vision and 3–5 values from the company profile (contract
 * §3.2). Values without a filled title are left out; returns null when neither mission, vision nor any value is filled.
 *
 * Payload `data`: array{mission_label: string|null, vision_label: string|null, values_heading: string|null,
 * mission: string|null, mission_lang?: string, vision: string|null, vision_lang?: string,
 * values: list<array{icon: string, title: string, title_lang?: string, description: string|null, description_lang?: string}>}
 */
class MissionVisionValuesPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $data = [
            'mission_label' => $context->text($section->contentValue('mission_label')),
            'vision_label' => $context->text($section->contentValue('vision_label')),
            'values_heading' => $context->text($section->contentValue('values_heading')),
        ];

        StoryTimelinePresenter::put($data, 'mission', $context->localized(CompanyProfileSettings::valueOrDefault('company_mission')));
        StoryTimelinePresenter::put($data, 'vision', $context->localized(CompanyProfileSettings::valueOrDefault('company_vision')));

        $values = [];
        $stored = CompanyProfileSettings::valueOrDefault('company_values');

        foreach (is_array($stored) ? $stored : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->localized($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $value = ['icon' => IconCatalog::normalize(is_string($item['icon'] ?? null) ? $item['icon'] : null)];
            StoryTimelinePresenter::put($value, 'title', $title);
            StoryTimelinePresenter::put($value, 'description', $context->localized($item['description'] ?? null));
            $values[] = $value;
        }

        $data['values'] = $values;

        if ($data['mission'] === null && $data['vision'] === null && $values === []) {
            return null;
        }

        return SectionPayload::static($data);
    }
}
