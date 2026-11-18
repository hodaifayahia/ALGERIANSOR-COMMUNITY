<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    /**
     * @var list<string>
     */
    private const array FEATURES = [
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

    public function up(): void
    {
        $this->migrator->inGroup('features', function (SettingsBlueprint $blueprint): void {
            foreach (self::FEATURES as $feature) {
                $blueprint->add($feature, true);
            }
        });
    }

    public function down(): void
    {
        foreach (self::FEATURES as $feature) {
            $this->migrator->deleteIfExists('features.'.$feature);
        }
    }
};
