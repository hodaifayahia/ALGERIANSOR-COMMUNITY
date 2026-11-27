<?php

use App\Enums\Role;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use App\Support\Brand\BrandColors;
use App\Support\Brand\Contrast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/*
 * App\Filament\AvatarProviders\InitialsAvatarProvider: the initials avatar of records that are not members (members
 * without a photo get their illustrated avatar, see IllustratedAvatarsTest).
 */

function brandAvatarSvg(string $dataUri): string
{
    expect($dataUri)->toStartWith('data:image/svg+xml;base64,');

    return (string) base64_decode(Str::after($dataUri, 'data:image/svg+xml;base64,'), true);
}

function brandAvatarMember(int $id, string $name, string $arabicName): User
{
    return User::factory()->make(['id' => $id, 'name' => $name, 'name_ar' => $arabicName]);
}

it('draws the initials of the member on a circle as an inline SVG image', function (): void {
    app()->setLocale('fr');

    $svg = brandAvatarSvg((new InitialsAvatarProvider)->get(brandAvatarMember(7, 'Amina Benaissa', 'أمينة بن عيسى')));

    expect($svg)->toStartWith('<svg xmlns="http://www.w3.org/2000/svg"')
        ->toContain('<circle cx="64" cy="64" r="64"')
        ->toContain('>AB</text>');
});

it('uses Arabic initials when the display name is Arabic', function (): void {
    app()->setLocale('ar');

    $svg = brandAvatarSvg((new InitialsAvatarProvider)->get(brandAvatarMember(7, 'Amina Benaissa', 'أمينة بن عيسى')));

    expect($svg)->toContain(">أ\u{200C}ع</text>");
});

it('refers to no other site', function (): void {
    $user = createUser(Role::Student);

    $svg = brandAvatarSvg((new InitialsAvatarProvider)->get($user));

    expect(str_replace('xmlns="http://www.w3.org/2000/svg"', '', $svg))
        ->not->toContain('http')
        ->not->toContain('href')
        ->not->toContain('url(');
});

it('gives each member a stable brand colour with initials readable on it', function (): void {
    $brandShades = array_merge(...array_values(array_map('array_values', BrandColors::palettes())));
    $provider = new InitialsAvatarProvider;

    foreach (range(1, 24) as $id) {
        $member = brandAvatarMember($id, 'Youcef Bahmed', 'يوسف باحمد');
        $svg = brandAvatarSvg($provider->get($member));

        preg_match('/<circle[^>]* fill="(#[0-9A-F]{6})"/', $svg, $circle);
        preg_match('/<text[^>]* fill="(#[0-9A-F]{6})"/', $svg, $text);

        expect($circle[1])->toBeIn($brandShades)
            ->and(Contrast::ratio($circle[1], $text[1]))->toBeGreaterThanOrEqual(4.5)
            ->and($provider->get($member))->toBe($provider->get(brandAvatarMember($id, 'Youcef Bahmed', 'يوسف باحمد')));
    }
});

it('draws a silhouette when the name has no letters', function (): void {
    $svg = brandAvatarSvg((new InitialsAvatarProvider)->get(brandAvatarMember(3, '', '')));

    expect($svg)->toContain('<path')
        ->not->toContain('<text');
});

it('works for any record with a name', function (): void {
    $record = new class extends Model
    {
        protected $attributes = ['id' => 5, 'name' => 'Zinedine Zidane'];
    };

    expect(brandAvatarSvg((new InitialsAvatarProvider)->get($record)))->toContain('>ZZ</text>');
});

it('takes the first letters of the first and last words', function (string $name, string $initials): void {
    expect(InitialsAvatarProvider::initialsOf($name))->toBe($initials);
})->with([
    'Latin name' => ['amina benaissa', 'AB'],
    'three words' => ['Mohamed el Amine Kaci', 'MK'],
    'Arabic name, kept as separate letters' => ['محمد الأمين قاسي', "م\u{200C}ق"],
    'single word' => ['  Nadia  ', 'N'],
    'leading punctuation' => ['[SYSTEM] Admin', 'SA'],
    'no letters' => ['  ', ''],
]);
