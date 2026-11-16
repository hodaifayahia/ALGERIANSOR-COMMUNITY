<?php

namespace Tests\Feature\PartnerApplications\Support;

/**
 * A complete, valid "Become a partner" submission (clearly fictional contact, `example.com`).
 */
final class PartnerApplicationPayload
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function valid(array $overrides = []): array
    {
        return array_merge([
            'organization_name' => 'Coopérative de démonstration',
            'organization_type' => 'cooperative',
            'website' => 'https://cooperative.example.com',
            'city' => 'Ghardaïa',
            'contact_name' => 'Samira Test',
            'contact_name_ar' => 'سميرة تجريبية',
            'contact_role' => 'Chargée de communication',
            'contact_email' => 'samira.test@example.com',
            'contact_phone' => '+213 29 88 12 34',
            'interests' => ['host_volunteers', 'expertise'],
            'message' => 'Nous souhaitons accueillir des étudiants bénévoles.',
            'privacy_consent' => true,
            'terms' => true,
            'homepage' => '',
        ], $overrides);
    }
}
