<?php

use App\Models\Faculty;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

it('requires passwords of at least ten characters with mixed case letters and numbers', function (string $password, bool $valid): void {
    $validator = Validator::make(['password' => $password], ['password' => Password::defaults()]);

    expect($validator->passes())->toBe($valid);
})->with([
    'strong' => ['Ghardaia2026', true],
    'too short' => ['Gh2026ab', false],
    'no uppercase' => ['ghardaia2026', false],
    'no lowercase' => ['GHARDAIA2026', false],
    'no number' => ['GhardaiaMzab', false],
]);

it('throws on lazy loading outside production', function (): void {
    User::factory()->count(2)->student()->create();

    User::query()->get()->first()?->profile;
})->throws(LazyLoadingViolationException::class);

it('throws on silently discarded attributes outside production', function (): void {
    new User(['name' => 'Amina', 'is_admin' => true]);
})->throws(MassAssignmentException::class);

it('falls back to Arabic for translatable content', function (): void {
    $faculty = Faculty::factory()->create(['name' => ['ar' => 'كلية الآداب واللغات']]);

    app()->setLocale('en');

    expect($faculty->name)->toBe('كلية الآداب واللغات');
});

it('starts Carbon in the Algerian Arabic locale', function (): void {
    expect(Carbon::getLocale())->toBe('ar_DZ')
        ->and(Carbon::create(2027, 1, 16)->translatedFormat('F'))->toBe('جانفي');
});

it('keeps the Algerian month names after a later change of the application locale', function (): void {
    app()->setLocale('fr');

    expect(Carbon::getLocale())->toBe('fr');

    app()->setLocale('ar');

    expect(Carbon::getLocale())->toBe('ar_DZ')
        ->and(Carbon::create(2027, 1, 16)->translatedFormat('F'))->toBe('جانفي');
});
