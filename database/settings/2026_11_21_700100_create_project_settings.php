<?php

use App\Settings\ProjectSettings;
use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Project settings (Phase 7 contract §3): team size, rubric weights, voting toggle and attachment size.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $defaults = ProjectSettings::defaults();

        $this->migrator->inGroup('projects', function (SettingsBlueprint $blueprint) use ($defaults): void {
            foreach ($defaults as $property => $value) {
                if (! $this->migrator->exists('projects.'.$property)) {
                    $blueprint->add($property, $value);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (array_keys(ProjectSettings::defaults()) as $property) {
            $this->migrator->deleteIfExists('projects.'.$property);
        }
    }
};
