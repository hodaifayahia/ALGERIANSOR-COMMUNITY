<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `contact_details` (Phase 3 contract §3.2, owner decision 0.3.5): the contact details of GeneralSettings and
 * CompanyProfileSettings through CompanyProfile (placeholder rule, valid e-mail addresses only), the social links
 * (absolute http(s) URLs only, through SafeUrl), and a static map image with a plain OpenStreetMap link built from the
 * office coordinates (nothing loads from a third party until the visitor follows it, P3-G).
 *
 * The press variant (option `press`, on /media-kit) shows the press e-mail address and no map.
 */
final class ContactDetailsPresenter implements SectionPresenter
{
    /**
     * Static when at least one detail or link is filled, else empty (hidden by default).
     *
     * @return SectionPayload data: array{press: bool, email: string|null, phone: string|null, address: string|null, address_lang: string|null, office_hours: string|null, office_hours_lang: string|null, response_time_note: string|null, response_time_note_lang: string|null, map_url: string|null, map_image: array<string, mixed>|null, map_heading: string|null, social: list<array{network: string, url: string}>, social_heading: string|null}
     */
    public function present(PageSection $section, SectionContext $context): SectionPayload
    {
        $locale = $context->locale->value;
        $press = (bool) $section->option('press', false);
        $contact = CompanyProfile::contact($locale);
        $social = CompanyProfile::social();
        $address = $context->localized(GeneralSettings::valueOrDefault('address'));
        $officeHours = $context->localized(CompanyProfileSettings::valueOrDefault('contact_office_hours'));
        $responseNote = $context->localized(CompanyProfileSettings::valueOrDefault('contact_response_time_note'));
        $mapUrl = $press ? null : $contact['map_url'];

        $data = [
            'press' => $press,
            'email' => $press ? $contact['press_email'] : $contact['email'],
            'phone' => $contact['phone'],
            'address' => $press ? null : ($address['text'] ?? null),
            'address_lang' => $press ? null : ($address['lang'] ?? null),
            'office_hours' => $press ? null : ($officeHours['text'] ?? null),
            'office_hours_lang' => $press ? null : ($officeHours['lang'] ?? null),
            'response_time_note' => $responseNote['text'] ?? null,
            'response_time_note_lang' => $responseNote['lang'] ?? null,
            'map_url' => $mapUrl,
            'map_image' => $mapUrl !== null ? $context->image('contact.map') : null,
            'map_heading' => $context->text($section->contentValue('map_heading')),
            'social' => $social,
            'social_heading' => $context->text($section->contentValue('social_heading')),
        ];

        $hasDetails = $data['email'] !== null || $data['phone'] !== null || $data['address'] !== null
            || $mapUrl !== null || $social !== [];

        return $hasDetails ? SectionPayload::static($data) : SectionPayload::empty($data);
    }
}
