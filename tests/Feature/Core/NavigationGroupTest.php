<?php

use App\Filament\Navigation\NavigationGroup;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

/*
 * Navigation groups enum and the `navigation` translation group (ar, fr, en).
 */

test('the navigation groups follow the order of the admin sidebar', function (): void {
    expect(NavigationGroup::cases())->toBe([
        NavigationGroup::Program,
        NavigationGroup::Website,
        NavigationGroup::Community,
        NavigationGroup::Activities,
        NavigationGroup::Projects,
        NavigationGroup::Partnerships,
        NavigationGroup::Members,
        NavigationGroup::Communication,
        NavigationGroup::Recognition,
        NavigationGroup::Settings,
    ]);
});

test('the navigation groups carry the Arabic menu labels of the programme', function (): void {
    app()->setLocale('ar');

    expect(array_map(fn (NavigationGroup $group): string => $group->getLabel(), NavigationGroup::cases()))
        ->toBe(['البرنامج', 'الموقع العام', 'المجتمع', 'الأنشطة', 'المشاريع', 'الشراكات', 'الأعضاء', 'الاتصال', 'الاعتراف', 'الإعدادات']);
});

test('every navigation group is labelled in every locale', function (string $locale): void {
    app()->setLocale($locale);

    foreach (NavigationGroup::cases() as $group) {
        expect(Lang::has("navigation.groups.{$group->value}", $locale, false))->toBeTrue()
            ->and($group->getLabel())->not->toStartWith('navigation.');
    }
})->with(['ar', 'fr', 'en']);

test('the navigation translations have identical, non-empty keys in Arabic, French and English', function (): void {
    $translations = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $translations[$locale] = Arr::dot(require lang_path("{$locale}/navigation.php"));
        ksort($translations[$locale]);
    }

    expect(array_keys($translations['fr']))->toBe(array_keys($translations['ar']))
        ->and(array_keys($translations['en']))->toBe(array_keys($translations['ar']));

    foreach ($translations as $locale => $values) {
        foreach ($values as $key => $value) {
            expect($value)->toBeString("{$locale}/navigation.{$key} must be a string")
                ->and(trim($value))->not->toBe('');
        }
    }
});
