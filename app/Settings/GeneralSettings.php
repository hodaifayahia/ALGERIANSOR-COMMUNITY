<?php

namespace App\Settings;

use App\Support\PublicSite\CompanyProfileManifest;
use App\Support\PublicSite\LocalizedValue;

/**
 * Site identity and contact details (group `general`).
 */
class GeneralSettings extends AsrSettings
{
    /**
     * Contact e-mail provided by the owner (QA plan §8; company-profile manifest `contact.email`).
     */
    public const string OWNER_CONTACT_EMAIL = 'algeriansorcommunity@gmail.com';

    /**
     * Social accounts provided by the owner (QA plan §8; manifest `social_links.*`).
     *
     * @var array<string, string>
     */
    public const array OWNER_SOCIAL_LINKS = [
        'email' => self::OWNER_CONTACT_EMAIL,
        'youtube' => 'https://www.youtube.com/@ALGERIANSORCOMMUNITY',
        'facebook' => 'https://www.facebook.com/profile.php?id=61591025387076',
        'x' => 'https://x.com/ALGERIANSOR',
        'instagram' => 'https://www.instagram.com/algeriansor_community/',
        'tiktok' => 'https://www.tiktok.com/@algeriansor_community',
    ];

    /** @var array<string, string> */
    public array $site_name;

    /** @var array<string, string> */
    public array $site_short_name;

    /** @var array<string, string> */
    public array $tagline;

    public ?string $contact_email;

    public ?string $contact_phone;

    /** @var array<string, string> */
    public array $address;

    /**
     * Keys: email, youtube, facebook, x, instagram, tiktok (null = hidden).
     * Typed with phpstan-var only: spatie/laravel-settings cannot build a cast for nullable array values.
     *
     * @phpstan-var array<string, string|null>
     */
    public array $social_links;

    /** Public-disk path of the logo for light backgrounds (null = bundled default). */
    public ?string $logo_light_path;

    /** Public-disk path of the logo for dark backgrounds (null = bundled default). */
    public ?string $logo_dark_path;

    /** Public-disk path of the favicon (null = bundled default). */
    public ?string $favicon_path;

    public static function group(): string
    {
        return 'general';
    }

    /**
     * @return list<string>
     */
    public static function socialNetworks(): array
    {
        return ['email', 'youtube', 'facebook', 'x', 'instagram', 'tiktok'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'site_name' => [
                'ar' => 'منصة المسؤولية الاجتماعية الجزائرية',
                'fr' => 'Plateforme de la Responsabilité Sociale Algérienne',
                'en' => 'Algerian Social Responsibility Platform',
            ],
            'site_short_name' => [
                'ar' => 'ASR',
                'fr' => 'ASR',
                'en' => 'ASR',
            ],
            'tagline' => [
                'ar' => 'تعلَّمها، عِشها، أثبِتها',
                'fr' => 'Apprendre, vivre, prouver',
                'en' => 'Learn it, live it, prove it',
            ],
            'contact_email' => self::OWNER_CONTACT_EMAIL,
            'contact_phone' => null,
            'address' => self::manifestAddress(),
            'social_links' => self::OWNER_SOCIAL_LINKS,
            'logo_light_path' => null,
            'logo_dark_path' => null,
            'favicon_path' => null,
        ];
    }

    /**
     * The programme office address of the company-profile manifest (`contact.address`): its `[TO FILL: …]`
     * translations until the owner gives the address (settings migration 2026_11_18_300200).
     *
     * @return array<string, string>
     */
    private static function manifestAddress(): array
    {
        $address = CompanyProfileManifest::field('contact.address')?->value;

        if (! LocalizedValue::isTranslations($address)) {
            return [];
        }

        /** @var array<string, string> $address */
        return $address;
    }
}
