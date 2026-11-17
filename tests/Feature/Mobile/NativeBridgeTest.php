<?php

use App\Enums\Role;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Android bridge script (Phase 10 contract §6.2, §14 p10-server): a small same-origin file, included by the public
 * layout and the panels, with the device endpoint and user metas for signed-in members only.
 */

it('ships a small bridge script without hard-coded hosts', function (): void {
    $path = public_path('js/asr-native.js');

    expect(is_file($path))->toBeTrue()
        ->and(filesize($path))->toBeLessThanOrEqual(6 * 1024);

    $script = (string) file_get_contents($path);

    expect($script)->not->toContain('http://')
        ->not->toContain('https://')
        ->toContain('isNativePlatform')
        ->toContain('push=1')
        ->toContain('X-XSRF-TOKEN')
        ->toContain('location.origin');
});

it('includes the script without the metas for guests', function (): void {
    get('/')->assertOk()
        ->assertSee('js/asr-native.js', false)
        ->assertDontSee('asr-native-devices', false)
        ->assertDontSee('asr-native-user', false);
});

it('adds the device endpoint and user metas for a signed-in member on a public page', function (): void {
    $user = createUser(Role::Student);

    actingAs($user)->get('/')->assertOk()
        ->assertSee('js/asr-native.js', false)
        ->assertSee('<meta name="asr-native-devices" content="'.route('native.devices.store').'">', false)
        ->assertSee('<meta name="asr-native-user" content="'.$user->uuid.'">', false);
});

it('includes the script and the metas in a panel page', function (): void {
    $user = createUser(Role::Student);

    actingAs($user)->get('/student')->assertOk()
        ->assertSee('js/asr-native.js', false)
        ->assertSee('name="asr-native-devices" content="'.route('native.devices.store').'"', false)
        ->assertSee('name="asr-native-user" content="'.$user->uuid.'"', false);
});
