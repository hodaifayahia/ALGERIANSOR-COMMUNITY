<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('branding', function (SettingsBlueprint $blueprint): void {
            $blueprint->add('primary_color', '#0E7C86');
            $blueprint->add('secondary_color', '#1F6F4A');
            $blueprint->add('accent_color', '#C8892B');
        });
    }

    public function down(): void
    {
        foreach (['primary_color', 'secondary_color', 'accent_color'] as $property) {
            $this->migrator->deleteIfExists('branding.'.$property);
        }
    }
};
