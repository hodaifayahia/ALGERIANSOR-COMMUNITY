<?php

namespace App\Rules;

use App\Settings\RegistrationSettings;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The e-mail domain whitelist of RegistrationSettings (only enforced while `restrict_email_domains` is on).
 */
class AllowedEmailDomain implements ValidationRule
{
    public function __construct(private readonly RegistrationSettings $settings) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $this->settings->allowsEmail($value)) {
            return;
        }

        $domains = array_map(
            static fn (string $domain): string => '@'.ltrim(trim($domain), '@'),
            $this->settings->allowed_email_domains,
        );

        $fail('account.register.validation.email_domain')->translate(['domains' => implode(', ', $domains)]);
    }
}
