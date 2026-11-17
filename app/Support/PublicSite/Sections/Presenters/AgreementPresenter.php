<?php

namespace App\Support\PublicSite\Sections\Presenters;

use App\Enums\AgreementStatus;
use App\Models\PageSection;
use App\Support\PublicSite\Agreements\AgreementSource;
use App\Support\PublicSite\CompanyProfile;
use App\Support\PublicSite\Sections\SectionContext;
use App\Support\PublicSite\Sections\SectionPayload;
use App\Support\PublicSite\Sections\SectionPresenter;

/**
 * `agreement` (/about): the summary of the cooperation agreement with the University of Ghardaïa, read only through
 * AgreementSource (ADR P3-O; the registry's primary agreement since Phase 8, ADR P8-D). Signing details are shown only for a
 * signed or active agreement. Returns null when the agreement has no filled title.
 *
 * Payload `data`: array{link_label: string|null, link_href: string|null, agreement: array{title: string, status: string,
 * status_label: string, type: string|null, type_label: string|null, parties: list<array{name: string, represented_by: string|null}>,
 * commitments: list<array{party: string|null, text: string, progress: int}>, objectives: string|null, reference: string|null,
 * signed_at: string|null, start_date: string|null, end_date: string|null, signatories: list<array{party: string|null, name: string, title: string|null}>,
 * shows_signing: bool}, university: array{name: string, short_name: string|null, url: string|null, logo: string|null},
 * lead_faculty: array{name: string, short_name: string|null}|null}
 */
class AgreementPresenter implements SectionPresenter
{
    public function __construct(protected AgreementSource $agreements) {}

    public function present(PageSection $section, SectionContext $context): ?SectionPayload
    {
        $locale = $context->locale->value;
        $agreement = $this->agreements->current($locale);

        if ($agreement === null) {
            return null;
        }

        $showsSigning = $agreement->status->requiresSigningDetails();
        $summary = $agreement->toArray();

        if (! $showsSigning) {
            $summary['signed_at'] = null;
            $summary['signatories'] = [];
        }

        $summary['status_label'] = (string) $agreement->status->getLabel();
        $summary['type_label'] = $agreement->type !== null ? (string) $agreement->type->getLabel() : null;
        $summary['shows_signing'] = $showsSigning;
        $summary['is_proposed'] = $agreement->status === AgreementStatus::Proposed;

        $linkHref = $context->href(is_string($section->contentValue('link_href')) ? $section->contentValue('link_href') : null);

        return SectionPayload::static([
            'link_label' => $linkHref !== null ? $context->text($section->contentValue('link_label')) : null,
            'link_href' => $linkHref,
            'agreement' => $summary,
            'university' => CompanyProfile::university($locale),
            'lead_faculty' => CompanyProfile::leadFaculty($locale),
        ]);
    }
}
