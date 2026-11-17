<?php

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Enums\Role;

it('has the sixteen guides of the contract, role guides first', function (): void {
    expect(HelpGuide::cases())->toHaveCount(16)
        ->and(HelpGuide::roleGuides())->toBe([HelpGuide::Student, HelpGuide::Teacher, HelpGuide::Admin, HelpGuide::InstitutionAdmin, HelpGuide::Partner])
        ->and(HelpGuide::topics())->toHaveCount(11);

    foreach (HelpGuide::cases() as $guide) {
        expect($guide->hasPrintSheet())->toBe($guide->isRole())
            ->and($guide->isRole())->toBe(in_array($guide, HelpGuide::roleGuides(), true));
    }
});

it('round-trips every slug and rejects unknown ones', function (): void {
    foreach (HelpGuide::cases() as $guide) {
        expect(HelpGuide::fromSlug($guide->slug()))->toBe($guide)
            ->and($guide->slug())->toMatch('/^[a-z]+(-[a-z]+)*$/');
    }

    expect(HelpGuide::InstitutionAdmin->slug())->toBe('institution-admin')
        ->and(HelpGuide::GettingStarted->slug())->toBe('getting-started')
        ->and(HelpGuide::fromSlug('institution_admin'))->toBeNull()
        ->and(HelpGuide::fromSlug('courses'))->toBeNull()
        ->and(HelpGuide::fromSlug(''))->toBeNull();
});

it('maps each member to the guide of his primary role, none for the media cell or a guest', function (Role $role, ?HelpGuide $expected): void {
    expect(HelpGuide::forUser(createUser($role)))->toBe($expected);
})->with([
    'admin' => [Role::Admin, HelpGuide::Admin],
    'institution admin' => [Role::InstitutionAdmin, HelpGuide::InstitutionAdmin],
    'teacher' => [Role::Teacher, HelpGuide::Teacher],
    'student' => [Role::Student, HelpGuide::Student],
    'partner' => [Role::Partner, HelpGuide::Partner],
    'student in the media cell' => [Role::MediaCell, HelpGuide::Student],
]);

it('returns no guide for a member whose only role is the media cell', function (): void {
    $member = createUser(Role::MediaCell);
    $member->syncRoles([Role::MediaCell->value]);

    expect(HelpGuide::forUser($member->refresh()))->toBeNull();
});

it('returns no guide for a guest', function (): void {
    expect(HelpGuide::forUser(null))->toBeNull();
});

it('lists the roles each guide is written for', function (): void {
    expect(HelpGuide::Student->roles())->toBe([Role::Student])
        ->and(HelpGuide::InstitutionAdmin->roles())->toBe([Role::InstitutionAdmin])
        ->and(HelpGuide::GettingStarted->roles())->toBe(Role::cases())
        ->and(HelpGuide::Privacy->roles())->toBe(Role::cases())
        ->and(HelpGuide::Talents->roles())->toBe([Role::Student, Role::Partner, Role::Admin, Role::InstitutionAdmin])
        ->and(HelpGuide::NewsNewsletter->roles())->toBe([Role::Admin, Role::InstitutionAdmin, Role::MediaCell])
        ->and(HelpGuide::Community->roles())->not->toContain(Role::Partner);
});

it('locates the Markdown files and refuses a quick-start sheet for a topic', function (): void {
    expect(HelpGuide::Partner->file(Locale::Fr))->toBe(resource_path('help/fr/partner.md'))
        ->and(HelpGuide::InstitutionAdmin->quickStartFile(Locale::Ar))->toBe(resource_path('help/ar/quick-start/institution-admin.md'));

    HelpGuide::Privacy->quickStartFile(Locale::Ar);
})->throws(LogicException::class);

it('has a Markdown file for every guide and quick-start sheet in every locale', function (): void {
    foreach (Locale::cases() as $locale) {
        foreach (HelpGuide::cases() as $guide) {
            expect($guide->file($locale))->toBeReadableFile();

            if ($guide->hasPrintSheet()) {
                expect($guide->quickStartFile($locale))->toBeReadableFile();
            }
        }
    }
});

it('labels every guide and gives it a title, summary and keywords in the three locales', function (): void {
    foreach (Locale::cases() as $locale) {
        app()->setLocale($locale->value);

        foreach (HelpGuide::cases() as $guide) {
            expect($guide->getLabel())->not->toStartWith('enums.');

            foreach (['title', 'summary', 'keywords'] as $field) {
                $key = "help.guides.{$guide->value}.{$field}";
                expect(__($key))->toBeString()->not->toBe($key)->not->toBe('');
            }
        }

        expect(__('navigation.pages.help'))->not->toBe('navigation.pages.help');
    }
});
