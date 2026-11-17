<?php

namespace App\Support\PublicSite;

use App\Models\Faculty;
use App\Models\Institution;
use App\Settings\CompanyProfileSettings;
use App\Settings\GeneralSettings;
use App\Support\Institutions\CurrentInstitution;

/**
 * Placeholder-aware reader of the company profile (contract §2.4, §2.6): CompanyProfileSettings, the contact
 * details and social links of GeneralSettings (Phase 1), and the University of Ghardaïa from the Phase 2 primary
 * institution (owner decision 0.3.2: one source of truth, never a second copy).
 *
 * Every value passes the placeholder rule (LocalizedValue) and every URL passes SafeUrl. The agreement is never read
 * here: AgreementSource is its only reader (P3-O). Stateless (static helpers).
 */
final class CompanyProfile
{
    /**
     * A translatable (or plain) text property of CompanyProfileSettings in the locale (default: current).
     */
    public static function text(string $property, ?string $locale = null): ?string
    {
        $value = LocalizedValue::resolve(self::raw($property), $locale ?? app()->getLocale());

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    /**
     * A property with placeholder strings stripped outside the placeholder environments (typed values unchanged).
     */
    public static function value(string $property): mixed
    {
        $value = self::raw($property);

        return PublicSiteMode::showsPlaceholders() ? $value : Placeholder::strip($value);
    }

    /**
     * A repeater property with every translation leaf resolved.
     *
     * @return list<array<array-key, mixed>>
     */
    public static function items(string $property, ?string $locale = null): array
    {
        $value = self::raw($property);

        if (! is_array($value)) {
            return [];
        }

        $locale ??= app()->getLocale();
        $items = [];

        foreach ($value as $item) {
            $resolved = LocalizedValue::resolve($item, $locale);

            if (is_array($resolved)) {
                $items[] = $resolved;
            }
        }

        return $items;
    }

    /**
     * @return array{email: string|null, phone: string|null, address: string|null, map_url: string|null, press_email: string|null}
     */
    public static function contact(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $email = self::email(GeneralSettings::valueOrDefault('contact_email'));
        $address = LocalizedValue::resolve(GeneralSettings::valueOrDefault('address'), $locale);
        $phone = LocalizedValue::resolve(GeneralSettings::valueOrDefault('contact_phone'), $locale);

        return [
            'email' => $email,
            'phone' => is_string($phone) && trim($phone) !== '' ? $phone : null,
            'address' => is_string($address) && trim($address) !== '' ? $address : null,
            'map_url' => self::mapUrl(),
            'press_email' => self::email(self::raw('contact_press_email')) ?? $email,
        ];
    }

    /**
     * Filled social links of GeneralSettings, in the order of GeneralSettings::socialNetworks(); the e-mail entry is a
     * `mailto:` link of a valid address, the others must be absolute http(s) URLs.
     *
     * @return list<array{network: string, url: string}>
     */
    public static function social(): array
    {
        $links = GeneralSettings::valueOrDefault('social_links');
        $links = is_array($links) ? $links : [];
        $social = [];

        foreach (GeneralSettings::socialNetworks() as $network) {
            $value = $links[$network] ?? null;

            if (! is_string($value) || Placeholder::contains($value)) {
                continue;
            }

            if ($network === 'email') {
                $email = self::email($value);

                if ($email !== null) {
                    $social[] = ['network' => $network, 'url' => 'mailto:'.$email];
                }

                continue;
            }

            $url = SafeUrl::from($value);

            if ($url !== null && str_starts_with(strtolower($url), 'http')) {
                $social[] = ['network' => $network, 'url' => $url];
            }
        }

        return $social;
    }

    /**
     * The University of Ghardaïa as recorded on the primary institution: translated name and short name, website
     * (SafeUrl) and the `card` logo conversion (null until a logo is uploaded: UIs show the name as text).
     *
     * @return array{name: string, short_name: string|null, url: string|null, logo: string|null}
     */
    public static function university(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return CurrentInstitution::instance()->runUnrestricted(function () use ($locale): array {
            $institution = Institution::primary();

            $name = LocalizedValue::resolve($institution->getTranslations('name'), $locale);
            $shortName = LocalizedValue::resolve($institution->getTranslations('short_name'), $locale);
            $website = is_string($institution->website) && ! Placeholder::contains($institution->website)
                ? SafeUrl::from($institution->website)
                : null;

            return [
                'name' => is_string($name) && $name !== '' ? $name : (string) $institution->code,
                'short_name' => is_string($shortName) && $shortName !== '' ? $shortName : null,
                'url' => $website !== null && str_starts_with(strtolower($website), 'http') ? $website : null,
                'logo' => $institution->logoUrl('card'),
            ];
        });
    }

    /**
     * The lead faculty of the partnership (CompanyProfileSettings.university_lead_faculty_id, a faculty of the primary
     * institution), or null.
     *
     * @return array{name: string, short_name: string|null}|null
     */
    public static function leadFaculty(?string $locale = null): ?array
    {
        $id = self::raw('university_lead_faculty_id');

        if (! is_numeric($id)) {
            return null;
        }

        $locale ??= app()->getLocale();

        return CurrentInstitution::instance()->runUnrestricted(function () use ($id, $locale): ?array {
            $faculty = Faculty::withoutInstitutionScope()
                ->where('institution_id', Institution::primaryId())
                ->find((int) $id);

            if (! $faculty instanceof Faculty) {
                return null;
            }

            $name = LocalizedValue::resolve($faculty->getTranslations('name'), $locale);
            $shortName = LocalizedValue::resolve($faculty->getTranslations('short_name'), $locale);

            if (! is_string($name) || $name === '') {
                return null;
            }

            return ['name' => $name, 'short_name' => is_string($shortName) && $shortName !== '' ? $shortName : null];
        });
    }

    /**
     * OpenStreetMap link of the office coordinates (a plain link: nothing loads from OSM until clicked), or null.
     */
    public static function mapUrl(): ?string
    {
        $latitude = self::raw('contact_map_latitude');
        $longitude = self::raw('contact_map_longitude');

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }

        $lat = round((float) $latitude, 6);
        $lng = round((float) $longitude, 6);

        if (abs($lat) > 90 || abs($lng) > 180) {
            return null;
        }

        return "https://www.openstreetmap.org/?mlat={$lat}&mlon={$lng}#map=17/{$lat}/{$lng}";
    }

    /**
     * The stored value of a CompanyProfileSettings property (defaults when the settings cannot be loaded).
     */
    private static function raw(string $property): mixed
    {
        return CompanyProfileSettings::valueOrDefault($property);
    }

    private static function email(mixed $value): ?string
    {
        if (! is_string($value) || Placeholder::contains($value)) {
            return null;
        }

        $value = trim($value);

        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false ? $value : null;
    }
}
