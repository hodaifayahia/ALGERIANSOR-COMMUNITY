<?php

namespace App\Settings;

/**
 * Sign-up rules (group `registration`).
 */
class RegistrationSettings extends AsrSettings
{
    public bool $registration_open;

    /** Only accept e-mail addresses of the allowed domains. */
    public bool $restrict_email_domains;

    /** @var list<string> */
    public array $allowed_email_domains;

    /** New teachers stay pending until an administrator approves them. */
    public bool $teachers_require_approval;

    /** New staff members stay pending until an administrator approves them. */
    public bool $staff_require_approval;

    public static function group(): string
    {
        return 'registration';
    }

    /**
     * Whether an e-mail address may register (always true while domains are not restricted).
     * Subdomains of an allowed domain are not accepted.
     */
    public function allowsEmail(string $email): bool
    {
        if (! $this->restrict_email_domains) {
            return true;
        }

        $domain = mb_strtolower(trim((string) substr((string) strrchr($email, '@'), 1)));

        if ($domain === '') {
            return false;
        }

        foreach ($this->allowed_email_domains as $allowedDomain) {
            if ($domain === mb_strtolower(trim($allowedDomain))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'registration_open' => true,
            'restrict_email_domains' => false,
            'allowed_email_domains' => ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'],
            'teachers_require_approval' => true,
            'staff_require_approval' => false,
        ];
    }
}
