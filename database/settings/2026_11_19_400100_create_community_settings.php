<?php

use App\Settings\CommunitySettings;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Community moderation settings (Phase 4 contract §3): banned-word lists and the automatic hide threshold.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = CommunitySettings::defaults();

        $this->migrator->inGroup('community', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $property => $value) {
                if (! $this->migrator->exists('community.'.$property)) {
                    $blueprint->add($property, $value);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys(CommunitySettings::defaults()) as $property) {
            $this->migrator->deleteIfExists('community.'.$property);
        }
    }
};
