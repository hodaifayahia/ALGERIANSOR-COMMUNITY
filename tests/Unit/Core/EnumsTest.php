<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use Filament\Support\Icons\Heroicon;

test('primary roles are admin, teacher and student in precedence order', function (): void {
    expect(Role::primary())->toBe([Role::Admin, Role::Teacher, Role::Student])
        ->and(Role::Admin->isPrimary())->toBeTrue()
        ->and(Role::Teacher->isPrimary())->toBeTrue()
        ->and(Role::Student->isPrimary())->toBeTrue()
        ->and(Role::MediaCell->isPrimary())->toBeFalse();
});

test('each role maps to its panel and the media cell to none', function (Role $role, ?string $panel): void {
    expect($role->panelId())->toBe($panel);
})->with([
    'admin' => [Role::Admin, 'admin'],
    'teacher' => [Role::Teacher, 'teacher'],
    'student' => [Role::Student, 'student'],
    'media cell' => [Role::MediaCell, null],
]);

test('role values are the spatie role names', function (): void {
    expect(Role::values())->toBe(['admin', 'teacher', 'student', 'media_cell']);
});

test('member types map to their default primary role', function (MemberType $type, Role $role): void {
    expect($type->defaultRole())->toBe($role);
})->with([
    'student' => [MemberType::Student, Role::Student],
    'teacher' => [MemberType::Teacher, Role::Teacher],
    'staff uses the participant panel' => [MemberType::Staff, Role::Student],
]);

test('academic levels belong to their LMD cycle in curriculum order', function (AcademicLevel $level, string $cycle, int $order): void {
    expect($level->cycle())->toBe($cycle)
        ->and($level->order())->toBe($order);
})->with([
    'L1' => [AcademicLevel::L1, 'licence', 1],
    'L2' => [AcademicLevel::L2, 'licence', 2],
    'L3' => [AcademicLevel::L3, 'licence', 3],
    'M1' => [AcademicLevel::M1, 'master', 4],
    'M2' => [AcademicLevel::M2, 'master', 5],
    'PhD' => [AcademicLevel::Phd, 'doctorate', 6],
]);

test('only pending and active accounts can sign in', function (AccountStatus $status, bool $canSignIn): void {
    expect($status->canSignIn())->toBe($canSignIn);
})->with([
    'pending' => [AccountStatus::Pending, true],
    'active' => [AccountStatus::Active, true],
    'suspended' => [AccountStatus::Suspended, false],
    'rejected' => [AccountStatus::Rejected, false],
]);

test('locales expose their direction and native name', function (Locale $locale, string $direction, string $nativeName): void {
    expect($locale->direction())->toBe($direction)
        ->and($locale->isRtl())->toBe($direction === 'rtl')
        ->and($locale->nativeName())->toBe($nativeName);
})->with([
    'arabic' => [Locale::Ar, 'rtl', 'العربية'],
    'french' => [Locale::Fr, 'ltr', 'Français'],
    'english' => [Locale::En, 'ltr', 'English'],
]);

test('Arabic uses the Algerian Carbon locale', function (): void {
    expect(Locale::Ar->carbonLocale())->toBe('ar_DZ')
        ->and(Locale::Fr->carbonLocale())->toBe('fr')
        ->and(Locale::En->carbonLocale())->toBe('en');
});

test('the Accept-Language header picks the best supported locale', function (?string $header, ?Locale $expected): void {
    expect(Locale::fromAcceptLanguage($header))->toBe($expected);
})->with([
    'missing header' => [null, null],
    'empty header' => ['', null],
    'unsupported only' => ['de-DE,de;q=0.9', null],
    'region subtag' => ['fr-FR', Locale::Fr],
    'quality order wins over position' => ['en;q=0.5,ar;q=0.9', Locale::Ar],
    'first supported of equal quality' => ['fr,en', Locale::Fr],
    'skips unsupported preferred language' => ['de-DE,de;q=0.9,en-GB;q=0.8,en;q=0.7', Locale::En],
    'zero quality is refused' => ['ar;q=0,fr;q=0.1', Locale::Fr],
    'underscore separator' => ['ar_DZ', Locale::Ar],
    'case insensitive' => ['EN-us', Locale::En],
]);

test('coloured enums return Filament colour names and Heroicon icons', function (): void {
    $colours = ['primary', 'secondary', 'accent', 'gray', 'success', 'warning', 'danger', 'info'];

    foreach ([...Role::cases(), ...MemberType::cases(), ...AccountStatus::cases()] as $case) {
        expect($case->getColor())->toBeIn($colours)
            ->and($case->getIcon())->toBeInstanceOf(Heroicon::class);
    }

    foreach (ProfileVisibility::cases() as $case) {
        expect($case->getIcon())->toBeInstanceOf(Heroicon::class);
    }
});
