<?php

use App\Settings\PublicSiteSettings;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Public site switches (Phase 3 contract §2.6). Texts come from the owner-approved landing copy.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = PublicSiteSettings::defaults();

        $this->migrator->inGroup('public_site', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $property => $value) {
                if (! $this->migrator->exists('public_site.'.$property)) {
                    $blueprint->add($property, $value);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys(PublicSiteSettings::defaults()) as $property) {
            $this->migrator->deleteIfExists('public_site.'.$property);
        }
    }
};
