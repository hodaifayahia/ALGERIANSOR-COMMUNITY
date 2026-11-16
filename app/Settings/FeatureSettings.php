<?php

namespace App\Settings;

/**
 * Module toggles (group `features`). Phase 1 ships every module switched on; each module
 * checks enabled('<feature>') once it exists.
 */
class FeatureSettings extends AsrSettings
{
    public const array FEATURES = [
        'community',
        'messaging',
        'announcements',
        'events',
        'initiatives',
        'projects',
        'incubator',
        'talents',
        'agreements',
        'partners',
        'news',
        'newsletter',
        'gamification',
        'web_push',
    ];

    public bool $community;

    public bool $messaging;

    public bool $announcements;

    public bool $events;

    public bool $initiatives;

    public bool $projects;

    public bool $incubator;

    public bool $talents;

    public bool $agreements;

    public bool $partners;

    public bool $news;

    public bool $newsletter;

    public bool $gamification;

    public bool $web_push;

    public static function group(): string
    {
        return 'features';
    }

    /**
     * Whether a module is switched on; unknown feature names are off.
     */
    public function enabled(string $feature): bool
    {
        if (! in_array($feature, self::FEATURES, true)) {
            return false;
        }

        return (bool) $this->{$feature};
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return array_fill_keys(self::FEATURES, true);
    }
}
