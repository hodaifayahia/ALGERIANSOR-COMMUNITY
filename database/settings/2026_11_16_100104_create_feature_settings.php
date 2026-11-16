<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('features', function (SettingsBlueprint $blueprint): void {
            foreach ([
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
            ] as $feature) {
                $blueprint->add($feature, true);
            }
        });
    }
};
