<?php

use App\Models\Announcement;
use App\Models\Device;
use App\Notifications\Announcements\AnnouncementPublished;
use App\Notifications\Channels\FcmChannel;
use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Cross-track journey of the Android app (Phases 10 contract §14 integrator): a student signs in on the web session
 * (Fortify), the app's bridge registers the phone through /native/devices (p10-server), a space announcement is
 * dispatched (Phase 5-6) and pushed through FCM HTTP v1 with a link on this site's host, and signing out removes the
 * phone.
 */

beforeEach(function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privatePem);

    $this->credentialsPath = storage_path('framework/testing/fcm-journey-'.Str::random(12).'.json');
    File::ensureDirectoryExists(dirname($this->credentialsPath));
    File::put($this->credentialsPath, (string) json_encode([
        'type' => 'service_account',
        'project_id' => 'asr-journey',
        'client_email' => 'push@asr-journey.iam.gserviceaccount.com',
        'private_key' => $privatePem,
    ]));

    config(['asr.push.fcm.credentials' => $this->credentialsPath, 'asr.push.fcm.project_id' => null]);

    Http::fake([
        'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.journey', 'expires_in' => 3600, 'token_type' => 'Bearer']),
        'fcm.googleapis.com/*' => Http::response(['name' => 'projects/asr-journey/messages/1']),
    ]);
});

afterEach(function (): void {
    File::delete($this->credentialsPath);
});

it('registers the phone on the web session, pushes an announcement to it and forgets it on logout', function (): void {
    $world = CampusWorld::create();
    $student = $world->shared['a'];

    $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($student);

    $this->postJson(route('native.devices.store'), ['token' => 'fcm-journey-phone', 'platform' => 'android', 'name' => 'Pixel 8'])
        ->assertCreated()
        ->assertJsonMissingPath('data.token');

    $device = $student->devices()->sole();

    expect($device->personal_access_token_id)->toBeNull()
        ->and(session('asr.native_device'))->toBe($device->uuid)
        ->and((new AnnouncementPublished(new Announcement))->via($student))->toContain(FcmChannel::class);

    $announcement = CurrentInstitution::instance()->runUnrestricted(fn (): Announcement => Announcement::factory()
        ->state(['notified_at' => null])
        ->forSpace($world->space['a'])
        ->create(['author_id' => $world->teacher['a']->id, 'title' => 'اجتماع الفريق يوم الأحد']));

    expect(app(AnnouncementService::class)->dispatchDue())->toBe(1);

    $pushes = Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'fcm.googleapis.com'));

    expect($pushes)->toHaveCount(1);

    $message = $pushes->first()[0]->data()['message'];
    $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

    expect($message['token'])->toBe('fcm-journey-phone')
        ->and($message['notification']['title'])->toContain('اجتماع الفريق يوم الأحد')
        ->and($message['data']['url'])->not->toBe('')
        ->and(parse_url($message['data']['url'], PHP_URL_HOST))->toBe($appHost)
        ->and($message['data']['category'])->toBe('announcements')
        ->and($announcement->fresh()->notified_at)->not->toBeNull();

    $this->post(route('logout'))->assertRedirect();

    $this->assertGuest();
    expect(Device::query()->whereKey($device->getKey())->exists())->toBeFalse();
});

it('keeps the phone of another member when a student signs out', function (): void {
    $world = CampusWorld::create();
    $other = Device::factory()->for($world->shared['b'])->create();

    $this->post(route('login.store'), ['email' => $world->shared['a']->email, 'password' => 'password'])->assertRedirect();
    $this->postJson(route('native.devices.store'), ['token' => 'fcm-journey-own', 'platform' => 'android'])->assertCreated();
    $this->post(route('logout'))->assertRedirect();

    expect(Device::query()->whereKey($other->getKey())->exists())->toBeTrue()
        ->and($world->shared['a']->devices()->count())->toBe(0);
});
