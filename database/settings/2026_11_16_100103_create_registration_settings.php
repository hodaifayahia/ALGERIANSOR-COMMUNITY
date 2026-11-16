<?php

use Spatie\LaravelSettings\Migrations\SettingsBlueprint;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->inGroup('registration', function (SettingsBlueprint $blueprint): void {
            $blueprint->add('registration_open', true);
            $blueprint->add('restrict_email_domains', false);
            $blueprint->add('allowed_email_domains', ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz']);
            $blueprint->add('teachers_require_approval', true);
            $blueprint->add('staff_require_approval', false);
        });
    }
};
