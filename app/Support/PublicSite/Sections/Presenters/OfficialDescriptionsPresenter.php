<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `official_descriptions` (/media-kit): ready-to-copy official texts for the press (contract §3.2): the programme
 * descriptions (short, medium, long), the company boilerplates (short, long) and key company facts. Unfilled texts are
 * left out (placeholder rule); returns null when no text is left.
 *
 * Payload `data`: array{programme_name: string|null, descriptions: list<array{key: 'short'|'medium'|'long', text: string, text_lang?: string}>,
 * boilerplates: list<array{key: 'short'|'long', text: string, text_lang?: string}>, facts: array{company_name: string|null,
 * name_ar: string|null, legal_form: string|null, founding_year: int|null, headquarters: string|null, website: string|null,
 * press_email: string|null}}
 */
class OfficialDescriptionsPresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $setting = static fn (string $property): mixed => CompanyProfileSettings::valueOrDefault($property);

        $descriptions = self::texts($context, [
            'short' => $setting('programme_description_short'),
            'medium' => $setting('programme_description_medium'),
            'long' => $setting('programme_description_long'),
        ]);

        $boilerplates = self::texts($context, [
            'short' => $setting('press_boilerplate_short'),
            'long' => $setting('press_boilerplate_long'),
        ]);

        if ($descriptions === [] && $boilerplates === []) {
            return null;
        }

        return SectionPayload::static([
            'programme_name' => $context->text($setting('programme_name')),
            'descriptions' => $descriptions,
            'boilerplates' => $boilerplates,
            'facts' => [
                'company_name' => $context->text($setting('company_name')),
                'name_ar' => $context->text($setting('company_name_ar')),
                'legal_form' => $context->text($setting('company_legal_form')),
                'founding_year' => StoryTimelinePresenter::year($setting('company_founding_year')),
                'headquarters' => $context->text($setting('company_headquarters')),
                'website' => StoryTimelinePresenter::externalUrl($context, $setting('company_website')),
                'press_email' => CompanyProfile::contact($context->locale->value)['press_email'],
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return list<array<string, string>>
     */
    private static function texts(SectionContext $context, array $values): array
    {
        $texts = [];

        foreach ($values as $key => $value) {
            $localized = $context->localized($value);

            if ($localized === null) {
                continue;
            }

            $entry = ['key' => $key];
            StoryTimelinePresenter::put($entry, 'text', $localized);
            $texts[] = $entry;
        }

        return $texts;
    }
}
