<?php

use App\Enums\DevicePlatform;
use App\Http\Middleware\EnsureApiAccountIsActive;
use App\Http\Requests\Mobile\StoreNativeDeviceRequest;
use App\Support\Push\FcmClient;
use App\Support\Push\PushMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

it('registers the native device routes behind auth, the account check and a throttle', function (): void {
    $store = Route::getRoutes()->getByName('native.devices.store');
    $destroy = Route::getRoutes()->getByName('native.devices.destroy');

    expect($store->methods())->toContain('POST')
        ->and($store->uri())->toBe('native/devices')
        ->and($destroy->methods())->toContain('DELETE')
        ->and($destroy->uri())->toBe('native/devices/current');

    foreach ([$store, $destroy] as $route) {
        expect($route->gatherMiddleware())->toContain('web', 'auth', EnsureApiAccountIsActive::class, 'throttle:10,1');
    }
});

it('registers the App Links statement outside the localized routes', function (): void {
    $route = Route::getRoutes()->getByName('app-links');

    expect($route->uri())->toBe('.well-known/assetlinks.json')
        ->and($route->gatherMiddleware())->toContain('cache.headers:public;max_age=3600')
        ->and($route->gatherMiddleware())->not->toContain('institution.public')
        ->and(Route::has('fr.app-links'))->toBeFalse();

    $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertHeader('Content-Type', 'application/json');
});

it('validates the native device payload, android only', function (array $payload, bool $passes): void {
    $rules = (new StoreNativeDeviceRequest)->rules();

    expect(Validator::make($payload, $rules)->passes())->toBe($passes);
})->with([
    'android' => [['token' => 'fcm-token', 'platform' => 'android', 'name' => 'ASR Android'], true],
    'no name' => [['token' => 'fcm-token', 'platform' => 'android'], true],
    'ios' => [['token' => 'fcm-token', 'platform' => 'ios'], false],
    'web' => [['token' => 'fcm-token', 'platform' => 'web'], false],
    'missing token' => [['platform' => 'android'], false],
    'token too long' => [['token' => str_repeat('a', 513), 'platform' => 'android'], false],
    'name too long' => [['token' => 'fcm-token', 'platform' => 'android', 'name' => str_repeat('a', 101)], false],
]);

it('exposes the mobile, push and help configuration', function (): void {
    expect(config('asr.mobile.app_id'))->toBeString()->not->toBe('')
        ->and(config('asr.mobile.sha256_fingerprints'))->toBeArray()
        ->and(config()->has('asr.push.fcm.credentials'))->toBeTrue()
        ->and(config()->has('asr.push.fcm.project_id'))->toBeTrue()
        ->and(config('asr.push.fcm.timeout'))->toBe(10)
        ->and(config('asr.help.search_max_results'))->toBe(20)
        ->and(config('asr.help.query_max_length'))->toBe(100);

    $example = file_get_contents(base_path('.env.example'));

    foreach (['ASR_APP_ID=', 'ASR_ANDROID_SHA256=', 'ASR_FCM_CREDENTIALS=', 'ASR_FCM_PROJECT_ID='] as $key) {
        expect($example)->toContain($key);
    }
});

it('serialises a push message', function (): void {
    $message = new PushMessage('Titre', 'Corps', null, 'events');

    expect($message->toArray())->toBe(['title' => 'Titre', 'body' => 'Corps', 'url' => null, 'category' => 'events'])
        ->and(app(FcmClient::class))->toBeInstanceOf(FcmClient::class)
        ->and(DevicePlatform::Android->value)->toBe('android');
});

it('adds no permission, so the permissions matrix stays up to date', function (): void {
    expect(Artisan::call('asr:permissions-matrix', ['--check' => true]))->toBe(0);
});
