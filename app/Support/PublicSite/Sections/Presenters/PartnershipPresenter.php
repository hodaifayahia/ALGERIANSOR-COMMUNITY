<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Models\PageSection;
use App\Settings\CompanyProfileSettings;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * The partnership (contract §3.2 `partnership`): the three parties and their roles, with the lead faculty and the
 * University of Ghardaïa read from the primary institution (`CompanyProfile::university()`/`leadFaculty()`), the
 * company name from the company profile, and the agreement status read only through `AgreementSource` (P3-O).
 */
final class PartnershipPresenter implements SectionPresenter
{
    /**
     * Party keys in display order (the diagram puts ALGERIANSOR COMMUNITY between the faculty and the students).
     *
     * @var list<string>
     */
    public const array PARTIES = ['faculty', 'algeriansor', 'students'];

    /**
     * @return SectionPayload|null `data`: array{diagram_label: string|null, parties: list<array{key: string, name: string, subtitle: string|null, role: string|null, detail: string|null, detail_lang?: string, icon: string, logo: string|null, url: string|null}>, agreement: array{label: string|null, status: string, signed_at: string|null, link_label: string|null, link_href: string|null}|null}
     */
    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $locale = $context->locale->value;
        $university = CompanyProfile::university($locale);
        $faculty = CompanyProfile::leadFaculty($locale);
        $companyName = $context->text(CompanyProfileSettings::valueOrDefault('company_name'));
        $parties = [];

        foreach (self::PARTIES as $key) {
            $content = $section->contentValue("parties.{$key}");

            if (! is_array($content)) {
                continue;
            }

            $name = $context->text($content['name'] ?? null);
            $subtitle = null;
            $logo = null;
            $url = null;

            if ($key === 'faculty') {
                if ($faculty !== null) {
                    $name = $faculty['name'];
                    $subtitle = $university['name'];
                }

                $logo = $university['logo'];
                $url = $university['url'];
            } elseif ($key === 'algeriansor' && $companyName !== null) {
                $name = $companyName;
            }

            if ($name === null) {
                continue;
            }

            $detail = $context->localized($content['detail'] ?? null);
            $party = [
                'key' => $key,
                'name' => $name,
                'subtitle' => $subtitle,
                'role' => $context->text($content['role'] ?? null),
                'detail' => $detail['text'] ?? null,
                'icon' => is_string($content['icon'] ?? null) && $content['icon'] !== '' ? $content['icon'] : 'users',
                'logo' => $logo,
                'url' => $url,
            ];

            if (($detail['lang'] ?? null) !== null) {
                $party['detail_lang'] = $detail['lang'];
            }

            $parties[] = $party;
        }

        if ($parties === []) {
            return null;
        }

        return SectionPayload::static([
            'diagram_label' => $context->text($section->contentValue('diagram_label')),
            'parties' => $parties,
            'agreement' => $this->agreement($section, $context),
        ]);
    }

    /**
     * The agreement badge (status and signing date), or null when hidden or when no agreement title is filled. The signing
     * date is shown only for a signed or active agreement, the same rule as AgreementPresenter and the fact sheet.
     *
     * @return array{label: string|null, status: string, signed_at: string|null, link_label: string|null, link_href: string|null}|null
     */
    private function agreement(PageSection $section, SectionContext $context): ?array
    {
        if (! (bool) $section->option('show_agreement_badge', true)) {
            return null;
        }

        $agreement = app(AgreementSource::class)->current($context->locale->value);

        if ($agreement === null) {
            return null;
        }

        return [
            'label' => $context->text($section->contentValue('agreement_label')),
            'status' => $agreement->status->value,
            'signed_at' => $agreement->status->requiresSigningDetails() ? $agreement->signedAt?->toDateString() : null,
            'link_label' => $context->text($section->contentValue('agreement_link')),
            'link_href' => $context->href('/about#agreement'),
        ];
    }
}
