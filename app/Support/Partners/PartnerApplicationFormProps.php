<?php

namespace App\Support\Partners;

use App\Enums\OrganizationType;
use App\Enums\PartnershipInterest;
use App\Http\Requests\Partners\StorePartnerApplicationRequest;

/**
 * The props of the "Become a partner" form (ADR-044, Phase 3 contract §8.3), shared by the Phase 2 page
 * (`PartnerApplicationController@create`) and the `partner_application_form` section of `/for-partners`, so the two
 * never drift. Option labels are translated in the current locale.
 */
final class PartnerApplicationFormProps
{
    /**
     * @return array{applicationsOpen: bool, organizationTypes: list<array{value: string, label: string}>, interests: list<array{value: string, label: string}>, consentVersion: string, rejectedRetentionDays: int, messageMaxLength: int}
     */
    public function __invoke(): array
    {
        return [
            'applicationsOpen' => StorePartnerApplicationRequest::applicationsOpen(),
            'organizationTypes' => self::options(OrganizationType::options()),
            'interests' => self::options(PartnershipInterest::options()),
            'consentVersion' => (string) config('asr.privacy.consent_version'),
            'rejectedRetentionDays' => (int) config('asr.partners.rejected_retention_days'),
            'messageMaxLength' => StorePartnerApplicationRequest::MESSAGE_MAX_LENGTH,
        ];
    }

    /**
     * @param  array<string, string>  $options
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $options): array
    {
        $list = [];

        foreach ($options as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => $label];
        }

        return $list;
    }
}
