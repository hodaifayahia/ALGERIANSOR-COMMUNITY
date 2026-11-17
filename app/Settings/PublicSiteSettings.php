<?php

namespace App\Settings;

use App\Enums\HeroExperimentMode;
use JsonException;

/**
 * Public site switches (group `public_site`, Phase 3 contract §2.6): SEO defaults, indexing, first-party analytics,
 * the hero A/B experiment, the Play Store link and the footer texts. The default Open Graph image is the `og.default`
 * site image (uploaded and re-encoded), so no raw file path is stored here.
 */
class PublicSiteSettings extends AsrSettings
{
    public const string LANDING_COPY = 'data/landing/landing-copy.json';

    /** @var array<string, string> */
    public array $default_meta_description;

    /** Effective only where `asr.public_site.indexable` allows indexing. */
    public bool $indexable;

    public bool $analytics_enabled;

    /** HeroExperimentMode value. */
    public string $hero_experiment_mode;

    /** `a` or `b`. */
    public string $hero_active_variant;

    /** https://play.google.com/… once the app is on Google Play. */
    public ?string $play_store_url;

    /** @var array<string, string> */
    public array $footer_about;

    /** @var array<string, string> */
    public array $footer_partnership;

    public static function group(): string
    {
        return 'public_site';
    }

    /**
     * Texts come from the owner-approved landing copy (database/data/landing/landing-copy.json).
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $copy = static::landingCopy();

        return [
            'default_meta_description' => static::translations(data_get($copy, 'seo.home.description')),
            'indexable' => true,
            'analytics_enabled' => true,
            'hero_experiment_mode' => HeroExperimentMode::Single->value,
            'hero_active_variant' => 'a',
            'play_store_url' => null,
            'footer_about' => static::translations(data_get($copy, 'footer.about')),
            'footer_partnership' => static::translations(data_get($copy, 'footer.partnership')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function landingCopy(): array
    {
        $path = database_path(self::LANDING_COPY);

        if (! is_file($path)) {
            return [];
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string, string>
     */
    protected static function translations(mixed $value): array
    {
        if (! is_array($value)) {
            return ['ar' => '', 'fr' => '', 'en' => ''];
        }

        $translations = [];

        foreach (['ar', 'fr', 'en'] as $locale) {
            $translations[$locale] = is_string($value[$locale] ?? null) ? $value[$locale] : '';
        }

        return $translations;
    }
}
