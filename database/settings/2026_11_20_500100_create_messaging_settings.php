<?php

use App\Settings\MessagingSettings;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Messaging settings (Phases 5-6 contract §3): attachment size limit and the student-to-student toggle.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = MessagingSettings::defaults();

        $this->migrator->inGroup('messaging', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $property => $value) {
                if (! $this->migrator->exists('messaging.'.$property)) {
                    $blueprint->add($property, $value);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys(MessagingSettings::defaults()) as $property) {
            $this->migrator->deleteIfExists('messaging.'.$property);
        }
    }
};
