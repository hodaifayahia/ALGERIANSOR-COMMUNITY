<?php

use App\Enums\Role;
use App\Filament\AvatarProviders\IllustratedAvatarProvider;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Support\Brand\IllustratedAvatars;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/*
 * App\Support\Brand\IllustratedAvatars and App\Filament\AvatarProviders\IllustratedAvatarProvider: the illustrated
 * avatars shown for members without a photo, and their picker on the profile page.
 */

it('bundles one WebP image per illustrated avatar', function (int $preset): void {
    $file = public_path(IllustratedAvatars::path($preset));

    expect($file)->toBeFile();

    $header = (string) file_get_contents($file, length: 12);

    expect(substr($header, 0, 4))->toBe('RIFF')
        ->and(substr($header, 8, 4))->toBe('WEBP')
        ->and(IllustratedAvatars::url($preset))->toBe(asset(sprintf('images/avatars/avatar-%02d.webp', $preset)));
})->with(range(1, 9));

it('lists the nine presets in order and accepts only those', function (): void {
    expect(IllustratedAvatars::presets())->toBe([1, 2, 3, 4, 5, 6, 7, 8, 9])
        ->and(IllustratedAvatars::isValid(1))->toBeTrue()
        ->and(IllustratedAvatars::isValid(9))->toBeTrue()
        ->and(IllustratedAvatars::isValid(0))->toBeFalse()
        ->and(IllustratedAvatars::isValid(10))->toBeFalse()
        ->and(IllustratedAvatars::isValid('3'))->toBeFalse()
        ->and(IllustratedAvatars::isValid(null))->toBeFalse();
});

it('keeps the avatar a member picked', function (): void {
    $member = createUser(Role::Student, ['avatar_preset' => 4]);

    expect(IllustratedAvatars::presetFor($member))->toBe(4)
        ->and(IllustratedAvatars::urlFor($member))->toBe(IllustratedAvatars::url(4));
});

it('derives a stable avatar from the uuid of a member who picked none', function (): void {
    $member = createUser(Role::Student);
    $preset = IllustratedAvatars::presetFor($member);

    expect($member->avatar_preset)->toBeNull()
        ->and($preset)->toBeIn(IllustratedAvatars::presets())
        ->and($preset)->toBe(IllustratedAvatars::presetForSeed($member->uuid))
        ->and(IllustratedAvatars::presetFor($member->fresh()))->toBe($preset);
});

it('ignores a stored preset that is out of range', function (): void {
    $member = createUser(Role::Student);
    $member->forceFill(['avatar_preset' => 42])->saveQuietly();

    expect(IllustratedAvatars::presetFor($member->fresh()))->toBe(IllustratedAvatars::presetForSeed($member->uuid));
});

it('spreads members over every preset', function (): void {
    $presets = collect(range(1, 300))
        ->map(fn (int $index): int => IllustratedAvatars::presetForSeed("member-{$index}"))
        ->unique();

    expect($presets)->toHaveCount(IllustratedAvatars::COUNT);
});

it('shows the illustrated avatar in the panels for members without a photo', function (): void {
    $member = createUser(Role::Student, ['avatar_preset' => 6]);
    Filament::setCurrentPanel('student');

    expect(Filament::getCurrentPanel()?->getDefaultAvatarProvider())->toBe(IllustratedAvatarProvider::class)
        ->and(Filament::getUserAvatarUrl($member))->toBe(IllustratedAvatars::url(6));
});

it('keeps the initials circle for records that are not members', function (): void {
    $record = new class extends Model
    {
        protected $attributes = ['id' => 5, 'name' => 'Zinedine Zidane'];
    };

    expect((new IllustratedAvatarProvider)->get($record))->toBe((new InitialsAvatarProvider)->get($record));
});

it('shows the member avatar in the dashboard greeting', function (): void {
    $student = createUser(Role::Student, ['avatar_preset' => 3]);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee(IllustratedAvatars::url(3), false);
});

it('offers the nine avatars on the profile page', function (): void {
    $student = createUser(Role::Student);

    $response = $this->actingAs($student)
        ->get('/student/profile')
        ->assertOk()
        ->assertSeeText(__('profile.fields.avatar_preset.label', [], 'ar'));

    foreach (IllustratedAvatars::presets() as $preset) {
        $response->assertSee(IllustratedAvatars::url($preset), false)
            ->assertSee(__('profile.fields.avatar_preset.option', ['number' => $preset], 'ar'), false);
    }
});

it('lets the member pick an illustrated avatar on the profile page', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->assertSchemaStateSet(['avatar_preset' => IllustratedAvatars::presetFor($student)])
        ->fillForm(['avatar_preset' => 8])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->refresh()->avatar_preset)->toBe(8)
        ->and(Filament::getUserAvatarUrl($student))->toBe(IllustratedAvatars::url(8));
});

it('refuses an avatar that does not exist', function (mixed $preset): void {
    $student = createUser(Role::Student, ['avatar_preset' => 2]);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['avatar_preset' => $preset])
        ->call('save')
        ->assertHasFormErrors(['avatar_preset']);

    expect($student->refresh()->avatar_preset)->toBe(2);
})->with([
    'out of range' => [12],
    'zero' => [0],
    'not a number' => ['../../.env'],
]);

it('lets a member without an institution pick an avatar too', function (): void {
    $admin = createUser(Role::Admin);
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin);

    Livewire::test(EditProfile::class)
        ->fillForm(['avatar_preset' => 5])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->refresh()->avatar_preset)->toBe(5);
});
