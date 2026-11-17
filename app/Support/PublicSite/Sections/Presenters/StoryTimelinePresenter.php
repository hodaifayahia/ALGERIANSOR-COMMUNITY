<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `story_timeline` (/about): the company's story and milestones from the company profile (contract §3.2). Every
 * company fact is a CMS value (owner decision 0.3.7): placeholders are stripped outside the placeholder environments
 * and, in the admin preview, replaced by the "to fill" badge. The full story is limited Markdown rendered through
 * SafeMarkdown. Returns null when nothing of the story is filled (static section, §3.4 rule 4).
 *
 * @phpstan-type TimelineItem array{date: string|null, title: string, title_lang?: string, description: string|null, description_lang?: string}
 * @phpstan-type Award array{year: int|null, title: string, issuer: string|null, url: string|null}
 *
 * Payload `data`: array{story_heading: string|null, timeline_heading: string|null, company: array{name: string|null,
 * name_ar: string|null, legal_form: string|null, registration_number: string|null, founding_year: int|null,
 * headquarters: string|null, tagline: string|null, website: string|null}, summary: string|null, summary_lang?: string,
 * founding_story: string|null, founding_story_lang?: string, full_story_html: string|null, timeline: list<TimelineItem>,
 * awards: list<Award>, university: array{name: string, short_name: string|null, url: string|null, logo: string|null},
 * image: array<string, mixed>}
 */
class StoryTimelinePresenter implements SectionPresenter
{
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $setting = static fn (string $property): mixed => CompanyProfileSettings::valueOrDefault($property);

        $data = [
            'story_heading' => $context->text($section->contentValue('story_heading')),
            'timeline_heading' => $context->text($section->contentValue('timeline_heading')),
            'company' => [
                'name' => $context->text($setting('company_name')),
                'name_ar' => $context->text($setting('company_name_ar')),
                'legal_form' => $context->text($setting('company_legal_form')),
                'registration_number' => $context->text($setting('company_registration_number')),
                'founding_year' => self::year($setting('company_founding_year')),
                'headquarters' => $context->text($setting('company_headquarters')),
                'tagline' => $context->text($setting('company_tagline')),
                'website' => self::externalUrl($context, $setting('company_website')),
            ],
        ];

        self::put($data, 'summary', $context->localized($setting('company_summary')));
        self::put($data, 'founding_story', $context->localized($setting('company_founding_story')));

        $data['full_story_html'] = $context->markdown($setting('company_full_story'));
        $data['timeline'] = $this->timeline($context, $setting('company_timeline'));
        $data['awards'] = $this->awards($context, $setting('company_awards'));

        if ($data['summary'] === null && $data['founding_story'] === null && $data['full_story_html'] === null && $data['timeline'] === []) {
            return null;
        }

        $data['university'] = CompanyProfile::university($context->locale->value);
        $data['image'] = $context->image('about.story', $data['company']['name'] ?? '');

        return SectionPayload::static($data);
    }

    /**
     * Milestones with a filled title, in the stored order.
     *
     * @return list<array<string, mixed>>
     */
    protected function timeline(SectionContext $context, mixed $items): array
    {
        $timeline = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->localized($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $entry = ['date' => $context->text(is_string($item['date'] ?? null) ? $item['date'] : null)];
            self::put($entry, 'title', $title);
            self::put($entry, 'description', $context->localized($item['description'] ?? null));
            $timeline[] = $entry;
        }

        return $timeline;
    }

    /**
     * @return list<array{year: int|null, title: string, issuer: string|null, url: string|null}>
     */
    protected function awards(SectionContext $context, mixed $items): array
    {
        $awards = [];

        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = $context->text($item['title'] ?? null);

            if ($title === null) {
                continue;
            }

            $awards[] = [
                'year' => self::year($item['year'] ?? null),
                'title' => $title,
                'issuer' => $context->text($item['issuer'] ?? null),
                'url' => self::externalUrl($context, $item['url'] ?? null),
            ];
        }

        return $awards;
    }

    /**
     * Sets `$key` and, when the text fell back to another locale, `<key>_lang`.
     *
     * @param  array<string, mixed>  $data
     * @param  array{text: string, lang: string|null}|null  $localized
     */
    public static function put(array &$data, string $key, ?array $localized): void
    {
        $data[$key] = $localized['text'] ?? null;

        if (($localized['lang'] ?? null) !== null) {
            $data[$key.'_lang'] = $localized['lang'];
        }
    }

    public static function year(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    /**
     * An admin-entered absolute http(s) URL (unsafe or relative values are dropped).
     */
    public static function externalUrl(SectionContext $context, mixed $value): ?string
    {
        $url = $context->href(is_string($value) ? $value : null);

        return $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }
}
