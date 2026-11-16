<?php

namespace App\Settings;

/**
 * Platform-wide sign-up switch (group `registration`).
 *
 * The registration rules themselves belong to each institution since Phase 2 (ADR-043): e-mail domains, domain
 * restriction, open/closed registrations and the approval switches live on App\Models\Institution
 * (`allowsEmail()`, `acceptsRegistrations()`, `requiresApprovalFor()`). This class only keeps the kill switch that
 * closes registration everywhere at once, whatever the institutions say.
 */
class RegistrationSettings extends AsrSettings
{
    public bool $registration_open;

    public static function group(): string
    {
        return 'registration';
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'registration_open' => true,
        ];
    }
}
