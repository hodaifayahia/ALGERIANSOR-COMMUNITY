<?php

use App\Enums\Role;
use App\Models\User;
use App\Providers\FortifyServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;

/*
 * Brute-force limits added after the security review: a per-address cap on sign-in (password spraying), a per-account
 * cap on mobile token requests whatever the address, and the Livewire upload throttle.
 */

beforeEach(function (): void {
    RateLimiter::clear('api-tokens');
});

it('caps sign-in attempts from one address across many accounts', function (): void {
    Sleep::fake();
    $this->freezeTime();
    $student = createUser(Role::Student);

    foreach (range(1, FortifyServiceProvider::LOGIN_ATTEMPTS_PER_ADDRESS) as $attempt) {
        $this->from(route('login'))
            ->post(route('login.store'), ['email' => "nobody{$attempt}@example.com", 'password' => 'wrong-password']);
    }

    $this->from(route('login'))
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('account.throttle.login', ['seconds' => 60])]);

    $this->assertGuest();
});

it('still lets members on another address sign in', function (): void {
    Sleep::fake();
    $this->freezeTime();
    $student = createUser(Role::Student);

    foreach (range(1, FortifyServiceProvider::LOGIN_ATTEMPTS_PER_ADDRESS) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->from(route('login'))
            ->post(route('login.store'), ['email' => "nobody{$attempt}@example.com", 'password' => 'wrong-password']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->from(route('login'))
        ->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($student);
});

it('caps mobile token requests for one account even when they come from many addresses', function (): void {
    Sleep::fake();
    $this->freezeTime();
    config(['asr.api.login_per_minute_per_email' => 3]);
    $student = User::factory()->student()->create();

    foreach (range(1, 3) as $attempt) {
        $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$attempt}"])
            ->postJson('/api/v1/tokens', ['email' => $student->email, 'password' => 'wrong-password', 'device_name' => 'Pixel 8'])
            ->assertStatus(422);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.99'])
        ->postJson('/api/v1/tokens', ['email' => $student->email, 'password' => 'password', 'device_name' => 'Pixel 8'])
        ->assertStatus(429);
});

it('throttles temporary uploads and never previews SVG files', function (): void {
    expect(config('livewire.temporary_file_upload.middleware'))->toBe('throttle:20,1')
        ->and(config('livewire.temporary_file_upload.preview_mimes'))->not->toContain('svg');
});
