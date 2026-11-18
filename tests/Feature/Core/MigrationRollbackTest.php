<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\LaravelSettings\Migrations\SettingsMigrator;

/*
 * Every migration can be rolled back and run again (QA plan §2, bug QA-002): a rollback that leaves a table or a
 * setting behind makes the next `migrate` fail. The full round trip on MySQL runs in scripts/qa/build-check.sh.
 */

function migrationFile(string $pattern): Migration
{
    $files = glob(database_path($pattern)) ?: [];

    expect($files)->toHaveCount(1);

    return require $files[0];
}

it('gives every migration and settings migration a down method', function (): void {
    $files = array_merge(glob(database_path('migrations/*.php')) ?: [], glob(database_path('settings/*.php')) ?: []);
    $irreversible = array_values(array_filter(
        $files,
        fn (string $file): bool => ! method_exists(require $file, 'down'),
    ));

    expect($files)->not->toBeEmpty()
        ->and(array_map('basename', $irreversible))->toBe([]);
});

it('drops and recreates the tables of the published package migrations', function (string $pattern, string $table): void {
    $migration = migrationFile($pattern);

    $migration->down();
    expect(Schema::hasTable($table))->toBeFalse();

    $migration->up();
    expect(Schema::hasTable($table))->toBeTrue();
})->with([
    'settings' => ['migrations/*_create_settings_table.php', 'settings'],
    'media' => ['migrations/*_create_media_table.php', 'media'],
    'activity log' => ['migrations/*_create_activity_log_table.php', 'activity_log'],
]);

it('removes and re-adds the properties of the first settings migrations', function (string $pattern, string $property): void {
    $migration = migrationFile($pattern);
    $migrator = app(SettingsMigrator::class);

    $migration->down();
    expect($migrator->exists($property))->toBeFalse();

    $migration->up();
    expect($migrator->exists($property))->toBeTrue();
})->with([
    'general' => ['settings/*_create_general_settings.php', 'general.site_name'],
    'branding' => ['settings/*_create_branding_settings.php', 'branding.primary_color'],
    'homepage' => ['settings/*_create_homepage_settings.php', 'homepage.hero_title'],
    'registration' => ['settings/*_create_registration_settings.php', 'registration.registration_open'],
    'features' => ['settings/*_create_feature_settings.php', 'features.community'],
]);
