<?php

use App\Enums\DevicePlatform;
use App\Enums\Role;
use App\Http\Controllers\Mobile\NativeDeviceController;
use App\Models\Device;
use App\Models\User;
use App\Support\Api\ApiTokenIssuer;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\deleteJson;

/*
 * Web-session devices of the Android app (Phase 10 contract §6.1, §5.3, §14 p10-server, ADR-126): registration on the
 * web session, removal of the session device, logout and password reset clean-up.
 */

/**
 * @return array{token: string, platform: string, name?: string}
 */
function nativeDevicePayload(string $token = 'fcm-native-1'): array
{
    return ['token' => $token, 'platform' => 'android'];
}

it('rejects guests with a JSON 401', function (string $method, string $uri): void {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['POST', '/native/devices'],
    ['DELETE', '/native/devices/current'],
]);

it('rejects inactive and unverified members with a 403', function (string $state): void {
    $user = User::factory()->student()->{$state}()->create();

    actingAs($user)->postJson('/native/devices', nativeDevicePayload())
        ->assertForbidden()
        ->assertJsonPath('message', __('api.inactive'));

    expect(Device::query()->count())->toBe(0);
})->with(['suspended', 'unverified']);

it('validates the payload', function (array $payload, string $field): void {
    actingAs(createUser(Role::Student))->postJson('/native/devices', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);
})->with([
    'missing token' => [['platform' => 'android'], 'token'],
    'token too long' => [['token' => str_repeat('a', 513), 'platform' => 'android'], 'token'],
    'ios refused' => [['token' => 'fcm-1', 'platform' => 'ios'], 'platform'],
    'web refused' => [['token' => 'fcm-1', 'platform' => 'web'], 'platform'],
    'name too long' => [['token' => 'fcm-1', 'platform' => 'android', 'name' => str_repeat('n', 101)], 'name'],
]);

it('registers a session device without an access token and remembers it in the session', function (): void {
    $user = createUser(Role::Student);

    $response = actingAs($user)->postJson('/native/devices', nativeDevicePayload())
        ->assertCreated()
        ->assertJsonPath('data.platform', 'android')
        ->assertJsonPath('data.name', 'ASR Android')
        ->assertJsonMissingPath('data.token');

    $device = Device::query()->sole();

    expect($device->user_id)->toBe($user->id)
        ->and($device->personal_access_token_id)->toBeNull()
        ->and($device->platform)->toBe(DevicePlatform::Android)
        ->and($response->json('data.uuid'))->toBe($device->uuid)
        ->and(session(NativeDeviceController::SESSION_KEY))->toBe($device->uuid)
        ->and($response->getContent())->not->toContain('fcm-native-1');
});

it('answers 200 when the same token is registered again', function (): void {
    $user = createUser(Role::Teacher);

    actingAs($user)->postJson('/native/devices', nativeDevicePayload())->assertCreated();
    actingAs($user)->postJson('/native/devices', [...nativeDevicePayload(), 'name' => 'Pixel'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Pixel');

    expect(Device::query()->count())->toBe(1);
});

it('re-binds a token held by another member without leaking his data', function (): void {
    $previous = createUser(Role::Student);
    $device = Device::factory()->for($previous)->create(['token' => 'fcm-shared', 'name' => 'Old phone']);
    $user = createUser(Role::Student);

    $response = actingAs($user)->postJson('/native/devices', nativeDevicePayload('fcm-shared'))->assertOk();

    expect($device->refresh()->user_id)->toBe($user->id)
        ->and($previous->devices()->count())->toBe(0)
        ->and($response->getContent())->not->toContain('fcm-shared')
        ->not->toContain($previous->email)
        ->not->toContain((string) $previous->uuid);
});

it('deletes the session device and stays idempotent', function (): void {
    $user = createUser(Role::Student);

    actingAs($user)->postJson('/native/devices', nativeDevicePayload())->assertCreated();

    deleteJson('/native/devices/current')->assertNoContent();
    expect(Device::query()->count())->toBe(0)
        ->and(session()->has(NativeDeviceController::SESSION_KEY))->toBeFalse();

    deleteJson('/native/devices/current')->assertNoContent();
});

it('never deletes another member\'s device named in the session', function (): void {
    $other = Device::factory()->for(createUser(Role::Student))->create();

    actingAs(createUser(Role::Student))
        ->withSession([NativeDeviceController::SESSION_KEY => $other->uuid])
        ->deleteJson('/native/devices/current')
        ->assertNoContent();

    expect($other->fresh())->not->toBeNull();
});

it('throttles registrations at ten a minute', function (): void {
    $user = createUser(Role::Student);

    foreach (range(1, 10) as $attempt) {
        actingAs($user)->postJson('/native/devices', nativeDevicePayload('fcm-'.$attempt))->assertSuccessful();
    }

    actingAs($user)->postJson('/native/devices', nativeDevicePayload('fcm-11'))->assertTooManyRequests();
});

it('deletes the session device when the member logs out', function (string $logoutRoute, Role $role): void {
    $user = createUser($role);
    $kept = Device::factory()->for($user)->create(['token' => 'fcm-other-phone']);

    actingAs($user)->postJson('/native/devices', nativeDevicePayload())->assertCreated();
    expect($user->devices()->count())->toBe(2);

    $this->post(route($logoutRoute))->assertRedirect();

    expect($user->devices()->pluck('id')->all())->toBe([$kept->id]);
})->with([
    'fortify' => ['logout', Role::Student],
    'panel' => ['filament.teacher.auth.logout', Role::Teacher],
]);

it('deletes session devices too when every token is revoked', function (): void {
    $user = createUser(Role::Student);

    actingAs($user)->postJson('/native/devices', nativeDevicePayload())->assertCreated();
    Device::factory()->for($user)->create();

    app(ApiTokenIssuer::class)->revokeAll($user);

    expect($user->devices()->count())->toBe(0);
});

it('keeps a member of another institution limited to his own devices', function (): void {
    $institution = createInstitution();
    $user = User::factory()->forInstitution($institution)->student()->create();
    $stranger = Device::factory()->for(createUser(Role::Student))->create();

    actingAs($user)->postJson('/native/devices', nativeDevicePayload('fcm-b'))->assertCreated();

    expect($user->devices()->pluck('token')->all())->toBe(['fcm-b'])
        ->and($stranger->fresh()->user_id)->not->toBe($user->id);
});
