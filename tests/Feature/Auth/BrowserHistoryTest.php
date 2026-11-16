<?php

use App\Enums\Role;
use App\Filament\Shared\Pages\Privacy;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The pages Inertia keeps in the browser history, props included (config/inertia.php `history`). Encrypted entries
 * become unreadable once the history is cleared, so Back cannot show a signed-out member's pages on a shared
 * computer. Browsers only encrypt in a secure context, so the default follows the scheme of APP_URL. Every sign-out
 * clears the history (Inertia::clearHistory()).
 */

/**
 * `history.encrypt` as config/inertia.php computes it with the given environment variables (null: not set), read
 * the way env() reads them ($_SERVER, then $_ENV, then getenv()). The real environment is put back afterwards.
 *
 * @param  array<string, string|null>  $variables
 */
function inertiaHistoryEncryptionWith(array $variables): mixed
{
    $put = function (string $name, ?string $server, ?string $env, ?string $process): void {
        if ($server === null) {
            unset($_SERVER[$name]);
        } else {
            $_SERVER[$name] = $server;
        }

        if ($env === null) {
            unset($_ENV[$name]);
        } else {
            $_ENV[$name] = $env;
        }

        putenv($process === null ? $name : "{$name}={$process}");
    };

    $original = [];

    foreach ($variables as $name => $value) {
        $process = getenv($name);
        $original[$name] = [
            isset($_SERVER[$name]) ? (string) $_SERVER[$name] : null,
            isset($_ENV[$name]) ? (string) $_ENV[$name] : null,
            $process === false ? null : $process,
        ];
        $put($name, $value, $value, $value);
    }

    try {
        return (require config_path('inertia.php'))['history']['encrypt'];
    } finally {
        foreach ($original as $name => [$server, $env, $process]) {
            $put($name, $server, $env, $process);
        }
    }
}

it('encrypts the browser history by default when the site is served over HTTPS', function (?string $appUrl, bool $encrypted): void {
    expect(inertiaHistoryEncryptionWith(['APP_URL' => $appUrl, 'INERTIA_ENCRYPT_HISTORY' => null]))->toBe($encrypted);
})->with([
    'https' => ['https://asr.univ-ghardaia.dz', true],
    'https in capital letters' => ['HTTPS://ASR.UNIV-GHARDAIA.DZ', true],
    'plain http' => ['http://asr.univ-ghardaia.dz', false],
    'local development over http' => ['http://localhost:8000', false],
    'no APP_URL' => [null, false],
]);

it('lets INERTIA_ENCRYPT_HISTORY override the default', function (string $appUrl, string $setting, bool $encrypted): void {
    expect(inertiaHistoryEncryptionWith(['APP_URL' => $appUrl, 'INERTIA_ENCRYPT_HISTORY' => $setting]))->toBe($encrypted);
})->with([
    'turned off over https' => ['https://asr.univ-ghardaia.dz', 'false', false],
    'turned on over http' => ['http://localhost:8000', 'true', true],
]);

it('clears the browser history when the member signs out', function (): void {
    asStudent();

    $this->post(route('logout'))
        ->assertRedirect('/')
        ->assertSessionHas('inertia.clear_history', true);

    expect($this->get(route('home'))->viewData('page')['clearHistory'])->toBeTrue()
        ->and($this->get(route('home'))->viewData('page')['clearHistory'])->toBeFalse();
});

it('answers a JSON sign-out with no content', function (): void {
    asStudent();

    $this->postJson(route('logout'))->assertNoContent();

    $this->assertGuest();
});

it('clears the browser history when the member signs out from a panel', function (): void {
    asTeacher();

    $this->post(route('filament.teacher.auth.logout'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('inertia.clear_history', true);
});

it('clears the browser history when the member deletes their account', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Privacy::class)
        ->callAction('deleteAccount', data: ['password' => 'password', 'confirmation' => $student->email])
        ->assertRedirect(route('login'));

    expect(session('inertia.clear_history'))->toBeTrue();
});

it('clears the browser history when a blocked account is signed out', function (): void {
    $this->actingAs(User::factory()->suspended()->student()->create())
        ->get('/student')
        ->assertRedirect(route('login'))
        ->assertSessionHas('inertia.clear_history', true);
});
