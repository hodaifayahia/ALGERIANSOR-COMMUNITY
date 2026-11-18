<?php

use App\Settings\GeneralSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Fills the contact e-mail and the social accounts the owner provided (QA plan §8, bug QA-006) on installations that
 * still have them empty or as `[TO FILL` placeholders. A value an administrator already entered is never replaced.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        if (self::isEmpty($this->current('general.contact_email'))) {
            $this->migrator->update('general.contact_email', fn (): string => GeneralSettings::OWNER_CONTACT_EMAIL);
        }

        $this->migrator->update('general.social_links', function (mixed $links): array {
            $links = self::toArray($links);

            foreach (GeneralSettings::OWNER_SOCIAL_LINKS as $network => $value) {
                if (self::isEmpty($links[$network] ?? null)) {
                    $links[$network] = $value;
                }
            }

            return $links;
        });
    }

    /**
     * Clears only the values this migration wrote (still equal to the owner's), so later edits survive a rollback.
     */
    public function down(): void
    {
        if ($this->current('general.contact_email') === GeneralSettings::OWNER_CONTACT_EMAIL) {
            $this->migrator->update('general.contact_email', fn (): ?string => null);
        }

        $this->migrator->update('general.social_links', function (mixed $links): array {
            $links = self::toArray($links);

            foreach (GeneralSettings::OWNER_SOCIAL_LINKS as $network => $value) {
                if (($links[$network] ?? null) === $value) {
                    $links[$network] = null;
                }
            }

            return $links;
        });
    }

    private function current(string $property): mixed
    {
        $value = null;

        $this->migrator->update($property, function (mixed $current) use (&$value): mixed {
            $value = $current;

            return $current;
        });

        return $value;
    }

    /**
     * The migrator decodes JSON payloads as objects (spatie/laravel-settings decode() without `associative`).
     *
     * @return array<string, mixed>
     */
    private static function toArray(mixed $links): array
    {
        if (is_object($links)) {
            $links = get_object_vars($links);
        }

        return is_array($links) ? $links : [];
    }

    private static function isEmpty(mixed $value): bool
    {
        return ! is_string($value) || trim($value) === '' || str_starts_with(trim($value), '[TO FILL');
    }
};
