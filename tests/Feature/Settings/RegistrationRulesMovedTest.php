<?php

use App\Settings\RegistrationSettings;
use Illuminate\Support\Facades\DB;

/*
 * The registration rules moved from the settings to the institutions (ADR-043, contract §3.9): the settings migration
 * 2026_11_17_100100 removes the four former properties, and RegistrationSettings keeps only the platform-wide switch.
 */

/**
 * @return list<string>
 */
function storedRegistrationSettings(): array
{
    return DB::table('settings')->where('group', 'registration')->orderBy('name')->pluck('name')->all();
}

it('keeps only the platform-wide switch in the registration settings', function (): void {
    expect(storedRegistrationSettings())->toBe(['registration_open'])
        ->and(app(RegistrationSettings::class)->toArray())->toBe(['registration_open' => true])
        ->and(RegistrationSettings::defaults())->toBe(['registration_open' => true]);
});

it('restores the former properties from the primary institution when rolled back, and removes them again', function (): void {
    primaryInstitution()->update([
        'restrict_email_domains' => true,
        'email_domains' => ['univ-ghardaia.dz'],
        'teachers_require_approval' => false,
        'staff_require_approval' => true,
    ]);

    $migration = require database_path('settings/2026_11_17_100100_move_registration_rules_to_institutions.php');

    $migration->down();

    $payload = fn (string $name): mixed => json_decode((string) DB::table('settings')->where('group', 'registration')->where('name', $name)->value('payload'), true);

    expect(storedRegistrationSettings())->toBe([
        'allowed_email_domains',
        'registration_open',
        'restrict_email_domains',
        'staff_require_approval',
        'teachers_require_approval',
    ])
        ->and($payload('restrict_email_domains'))->toBeTrue()
        ->and($payload('allowed_email_domains'))->toBe(['univ-ghardaia.dz'])
        ->and($payload('teachers_require_approval'))->toBeFalse()
        ->and($payload('staff_require_approval'))->toBeTrue();

    $migration->up();

    expect(storedRegistrationSettings())->toBe(['registration_open']);
});
