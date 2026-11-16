<?php

namespace App\Rules;

use App\Models\Institution;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The e-mail domains of one institution (ADR-043): only enforced while the institution restricts registrations to
 * its domains (Institution::allowsEmail(), exact match, sub-domains refused). The message names the institution and
 * its domains.
 */
class AllowedEmailDomain implements ValidationRule
{
    public function __construct(private readonly Institution $institution) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $this->institution->allowsEmail($value)) {
            return;
        }

        $domains = array_map(
            static fn (string $domain): string => '@'.$domain,
            $this->institution->normalizedEmailDomains(),
        );

        $fail('account.register.validation.email_domain')->translate([
            'institution' => (string) $this->institution->name,
            'domains' => implode(', ', $domains),
        ]);
    }
}
