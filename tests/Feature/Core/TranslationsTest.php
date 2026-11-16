<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

dataset('locales', ['ar', 'fr', 'en']);

dataset('enums', [
    'Role' => [Role::class],
    'MemberType' => [MemberType::class],
    'AcademicLevel' => [AcademicLevel::class],
    'AccountStatus' => [AccountStatus::class],
    'Locale' => [Locale::class],
    'ProfileVisibility' => [ProfileVisibility::class],
]);

test('every enum case has a label in every locale', function (string $enum, string $locale): void {
    app()->setLocale($locale);

    /** @var class-string<BackedEnum> $enum */
    foreach ($enum::cases() as $case) {
        $key = 'enums.'.$enum::translationGroup().'.'.$case->value;

        expect(Lang::has($key, $locale, false))->toBeTrue("Missing {$locale} translation [{$key}]")
            ->and($case->getLabel())->toBe(__($key))
            ->and($case->getLabel())->not->toBe($key);
    }
})->with('enums')->with('locales');

test('academic cycles and visibility descriptions are translated in every locale', function (string $locale): void {
    app()->setLocale($locale);

    foreach (AcademicLevel::cases() as $level) {
        expect(Lang::has('enums.academic_cycle.'.$level->cycle(), $locale, false))->toBeTrue()
            ->and($level->cycleLabel())->not->toStartWith('enums.');
    }

    foreach (ProfileVisibility::cases() as $visibility) {
        expect(Lang::has('enums.profile_visibility_description.'.$visibility->value, $locale, false))->toBeTrue()
            ->and($visibility->getDescription())->not->toStartWith('enums.');
    }
})->with('locales');

test('enum labels follow the application locale', function (): void {
    app()->setLocale('ar');
    expect(Role::Teacher->getLabel())->toBe('أستاذ');

    app()->setLocale('fr');
    expect(Role::Teacher->getLabel())->toBe('Enseignant');

    app()->setLocale('en');
    expect(Role::Teacher->getLabel())->toBe('Teacher')
        ->and(AcademicLevel::options())->toHaveKeys(['l1', 'l2', 'l3', 'm1', 'm2', 'phd']);
});

test('core translation groups have identical keys in Arabic, French and English', function (string $group): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $path = lang_path("{$locale}/{$group}.php");
        expect($path)->toBeFile();

        $keys[$locale] = array_keys(Arr::dot(require $path));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
})->with(['asr', 'enums', 'models']);

test('no core translation is left empty', function (string $group, string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/{$group}.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/{$group}.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('');
    }
})->with(['asr', 'enums', 'models'])->with('locales');

test('model labels exist for every Phase 1 model', function (string $model, string $locale): void {
    expect(Lang::has("models.{$model}.singular", $locale, false))->toBeTrue()
        ->and(Lang::has("models.{$model}.plural", $locale, false))->toBeTrue();
})->with(['user', 'user_profile', 'faculty', 'department', 'cause', 'role', 'permission', 'activity'])->with('locales');
