<?php

/*
 * The Hostinger deploy script (deploy-hostinger.sh, bug QA-008): settings are cached forever
 * (SETTINGS_CACHE_ENABLED=true in production, spatie/laravel-settings), so every deploy clears that cache after the
 * migrations, and a rollback clears it too; otherwise settings migrations never reach the live site.
 */

function deployScript(): string
{
    return (string) file_get_contents(base_path('deploy-hostinger.sh'));
}

it('clears the settings cache after migrating', function (): void {
    $script = deployScript();
    $migrate = strpos($script, '$PHP artisan migrate --force');
    $clear = strpos($script, '$PHP artisan settings:clear-cache', (int) $migrate);
    $switch = strpos($script, 'mv -Tf "$HOME/$APP_DIR/current.tmp"', (int) $migrate);

    expect($migrate)->not->toBeFalse()
        ->and($clear)->not->toBeFalse()
        ->and($clear)->toBeLessThan($switch);
});

it('clears the settings cache on rollback', function (): void {
    $script = deployScript();
    $rollback = (string) substr($script, (int) strpos($script, 'cmd_rollback()'));

    expect($rollback)->toContain('artisan settings:clear-cache');
});

it('documents the settings cache step in the deployment checklist', function (): void {
    expect((string) file_get_contents(base_path('docs/DEPLOYMENT.md')))->toContain('php artisan settings:clear-cache');
});
