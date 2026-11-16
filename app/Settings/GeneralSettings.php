<?php

namespace App\Settings;

/**
 * Site identity and contact details (group `general`).
 */
class GeneralSettings extends AsrSettings
{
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
            'contact_email' => null,
            'contact_phone' => null,
            'address' => [
                'ar' => 'جامعة غرداية، غرداية 47000، الجزائر',
                'fr' => 'Université de Ghardaïa, Ghardaïa 47000, Algérie',
                'en' => 'University of Ghardaïa, Ghardaïa 47000, Algeria',
            ],
            'social_links' => [
                'email' => null,
                'youtube' => null,
                'facebook' => null,
                'x' => null,
                'instagram' => null,
                'tiktok' => null,
            ],
            'logo_light_path' => null,
            'logo_dark_path' => null,
            'favicon_path' => null,
        ];
    }
}
