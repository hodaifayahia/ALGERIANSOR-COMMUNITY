<?php

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as RoleModel;

it('casts status, locale and timestamps', function (): void {
    $user = User::factory()->create([
        'status' => 'pending',
        'locale' => 'fr',
        'onboarded_at' => '2026-01-02 10:00:00',
    ])->refresh();

    expect($user->status)->toBe(AccountStatus::Pending)
        ->and($user->locale)->toBe(Locale::Fr)
        ->and($user->onboarded_at)->toBeInstanceOf(Carbon::class);
});

it('defaults new accounts to pending and Arabic', function (): void {
    $user = new User;

    expect($user->status)->toBe(AccountStatus::Pending)
        ->and($user->locale)->toBe(Locale::Ar)
        ->and($user->isPending())->toBeTrue();
});

it('generates an ordered public uuid and uses it as the route key', function (): void {
    $user = User::factory()->create();

    expect(Str::isUuid($user->uuid))->toBeTrue()
        ->and($user->getRouteKeyName())->toBe('uuid')
        ->and($user->getRouteKey())->toBe($user->uuid)
        ->and($user->getKey())->toBeInt()
        ->and((new User)->resolveRouteBinding($user->uuid)?->is($user))->toBeTrue();
});

it('hides secrets when serialized', function (): void {
    $user = User::factory()->withTwoFactor()->create();

    expect($user->toArray())->not->toHaveKeys(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])
        ->and($user->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and($user->recoveryCodes())->toHaveCount(8);
});

it('has a profile, causes with a pivot date and an approver', function (): void {
    $admin = createUser(Role::Admin);
    $teacher = User::factory()->teacher()->create(['approved_by' => $admin->id, 'approved_at' => now()]);
    $teacher->causes()->attach(Cause::factory()->count(2)->create());

    $teacher->load(['profile', 'causes', 'approver']);

    expect($teacher->profile)->toBeInstanceOf(UserProfile::class)
        ->and($teacher->profile->member_type)->toBe(MemberType::Teacher)
        ->and($teacher->causes)->toHaveCount(2)
        ->and($teacher->causes->first()->pivot->created_at)->not->toBeNull()
        ->and($teacher->approver?->is($admin))->toBeTrue();
});

it('shows the Arabic-script name in Arabic and the Latin-script name otherwise', function (): void {
    $user = User::factory()->make(['name' => 'Youcef Bahmed', 'name_ar' => 'يوسف باحمد']);

    app()->setLocale('ar');
    expect($user->display_name)->toBe('يوسف باحمد')
        ->and($user->getFilamentName())->toBe('يوسف باحمد');

    app()->setLocale('fr');
    expect($user->display_name)->toBe('Youcef Bahmed');

    app()->setLocale('en');
    expect($user->display_name)->toBe('Youcef Bahmed')
        ->and($user->getFilamentName())->toBe('Youcef Bahmed');
});

it('falls back to the other script when a name is missing', function (): void {
    app()->setLocale('ar');
    expect(User::factory()->make(['name' => 'Youcef Bahmed', 'name_ar' => ''])->display_name)->toBe('Youcef Bahmed');

    app()->setLocale('en');
    expect(User::factory()->make(['name' => '', 'name_ar' => 'يوسف باحمد'])->display_name)->toBe('يوسف باحمد');
});

it('builds initials from the first and last words of the display name', function (): void {
    $user = User::factory()->make(['name' => 'fatma zohra hadj brahim', 'name_ar' => 'فاطمة الزهراء حاج إبراهيم']);

    app()->setLocale('en');
    expect($user->initials)->toBe('FB');

    app()->setLocale('ar');
    expect($user->initials)->toBe("ف\u{200C}إ");

    app()->setLocale('en');
    expect(User::factory()->make(['name' => 'Amina'])->initials)->toBe('A');
});

it('reports the primary role and the role helpers', function (Role $role, string $helper): void {
    $user = createUser($role);

    expect($user->primaryRole())->toBe($role)
        ->and($user->{$helper}())->toBeTrue()
        ->and($user->isMediaCell())->toBeFalse();
})->with([
    'admin' => [Role::Admin, 'isAdmin'],
    'teacher' => [Role::Teacher, 'isTeacher'],
    'student' => [Role::Student, 'isStudent'],
]);

it('keeps the primary role of media cell members', function (): void {
    $member = createUser(Role::MediaCell);

    expect($member->primaryRole())->toBe(Role::Student)
        ->and($member->isStudent())->toBeTrue()
        ->and($member->isMediaCell())->toBeTrue()
        ->and($member->profile?->member_type)->toBe(MemberType::Student);
});

it('applies admin > teacher > student precedence to inconsistent roles', function (): void {
    $user = User::factory()->create();
    $user->assignRole(Role::Student->value, Role::Admin->value);

    expect($user->primaryRole())->toBe(Role::Admin)
        ->and(User::factory()->create()->primaryRole())->toBeNull();
});

it('lands each kind of member on the right panel', function (Closure $makeUser, ?string $panel): void {
    expect($makeUser()->homePanelId())->toBe($panel);
})->with([
    'admin' => [fn () => createUser(Role::Admin), 'admin'],
    'teacher' => [fn () => createUser(Role::Teacher), 'teacher'],
    'student' => [fn () => createUser(Role::Student), 'student'],
    'staff' => [fn () => createStaff(), 'student'],
    'student in the media cell' => [fn () => createUser(Role::MediaCell), 'student'],
    'media cell only' => [fn () => tap(User::factory()->create())->assignRole(Role::MediaCell->value), 'admin'],
    'no role' => [fn () => User::factory()->create(), null],
]);

it('is active only when the status is active and the account is not deleted', function (): void {
    $active = User::factory()->create();
    $deleted = tap(User::factory()->create())->delete();

    expect($active->isActive())->toBeTrue()
        ->and(User::factory()->pending()->create()->isActive())->toBeFalse()
        ->and(User::factory()->suspended()->create()->isActive())->toBeFalse()
        ->and(User::factory()->rejected()->create()->isActive())->toBeFalse()
        ->and($deleted->isActive())->toBeFalse();
});

it('requires onboarding only from teachers and students who have not finished it', function (Closure $makeUser, bool $needsOnboarding): void {
    expect($makeUser()->needsOnboarding())->toBe($needsOnboarding);
})->with([
    'new teacher' => [fn () => User::factory()->notOnboarded()->teacher()->create(), true],
    'new student' => [fn () => User::factory()->notOnboarded()->student()->create(), true],
    'new staff member' => [fn () => User::factory()->notOnboarded()->staff()->create(), true],
    'onboarded student' => [fn () => User::factory()->onboarded()->student()->create(), false],
    'admin' => [fn () => User::factory()->notOnboarded()->admin()->create(), false],
    'no role' => [fn () => User::factory()->notOnboarded()->create(), false],
]);

it('prefers the stored locale for notifications', function (): void {
    expect(User::factory()->create(['locale' => Locale::Fr])->preferredLocale())->toBe('fr');
});

it('has no avatar url until an avatar is uploaded', function (): void {
    expect(User::factory()->create()->getFilamentAvatarUrl())->toBeNull();
});

it('serves the re-encoded WebP thumbnail as the avatar and keeps the original private', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->create();

    $media = $user->addMedia(UploadedFile::fake()->image('avatar.jpg', 640, 480))
        ->toMediaCollection(User::AVATAR_COLLECTION);

    $thumbnail = $media->getPathRelativeToRoot('thumb');
    $size = getimagesize(Storage::disk('public')->path($thumbnail));

    expect($user->fresh()?->getFilamentAvatarUrl())->toBe($media->getUrl('thumb'))
        ->and($media->disk)->toBe('local')
        ->and($media->conversions_disk)->toBe('public')
        ->and(Storage::disk('local')->exists($media->getPathRelativeToRoot()))->toBeTrue()
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse()
        ->and($thumbnail)->toEndWith('.webp')
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot('preview')))->toBeTrue()
        ->and($size !== false ? [$size[0], $size[1]] : null)->toBe([128, 128]);
});

it('keeps a single avatar per user', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $user = User::factory()->create();

    $user->addMedia(UploadedFile::fake()->image('first.png', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);
    $user->addMedia(UploadedFile::fake()->image('second.png', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);

    expect($user->fresh()?->getMedia(User::AVATAR_COLLECTION))->toHaveCount(1);
});

it('lets only holders of Impersonate:User impersonate', function (): void {
    expect(createUser(Role::Admin)->canImpersonate())->toBeTrue()
        ->and(createUser(Role::Teacher)->canImpersonate())->toBeFalse()
        ->and(createUser(Role::Student)->canImpersonate())->toBeFalse()
        ->and(createUser(Role::MediaCell)->canImpersonate())->toBeFalse();
});

it('can be impersonated only when active and not an administrator', function (): void {
    expect(createUser(Role::Student)->canBeImpersonated())->toBeTrue()
        ->and(createUser(Role::Teacher)->canBeImpersonated())->toBeTrue()
        ->and(createUser(Role::Admin)->canBeImpersonated())->toBeFalse()
        ->and(createUser(Role::Student, ['status' => AccountStatus::Suspended])->canBeImpersonated())->toBeFalse()
        ->and(tap(createUser(Role::Student))->delete()->canBeImpersonated())->toBeFalse()
        ->and(User::factory()->student()->unverified()->create()->canBeImpersonated())->toBeFalse();
});

it('approves a pending account and records who approved it', function (): void {
    $admin = createUser(Role::Admin);
    $teacher = User::factory()->pending()->teacher()->create(['status_reason' => 'waiting']);

    $teacher->approve($admin);
    $teacher->refresh();

    expect($teacher->status)->toBe(AccountStatus::Active)
        ->and($teacher->approved_by)->toBe($admin->id)
        ->and($teacher->approved_at)->not->toBeNull()
        ->and($teacher->status_changed_at)->not->toBeNull()
        ->and($teacher->status_reason)->toBeNull();
});

it('changes the status with a reason', function (): void {
    $student = createUser(Role::Student);

    $student->changeStatus(AccountStatus::Suspended, 'Repeated spam');
    $student->refresh();

    expect($student->status)->toBe(AccountStatus::Suspended)
        ->and($student->status_reason)->toBe('Repeated spam')
        ->and($student->status_changed_at)->not->toBeNull();
});

it('scopes active and pending accounts', function (): void {
    $active = User::factory()->create();
    $pending = User::factory()->pending()->create();
    User::factory()->suspended()->create();

    expect(User::query()->active()->pluck('id')->all())->toBe([$active->id])
        ->and(User::query()->pending()->pluck('id')->all())->toBe([$pending->id]);
});

it('logs institution, identity, status and locale changes but never secrets', function (): void {
    $user = User::factory()->create(['name' => 'Amina Kacemi']);

    $created = Activity::query()->where('subject_id', $user->id)->where('event', 'created')->sole();
    expect(array_keys($created->attribute_changes['attributes']))->toEqualCanonicalizing(['institution_id', 'name', 'name_ar', 'email', 'status', 'locale']);

    $user->update(['password' => 'Another-secret-42', 'last_login_at' => now()]);
    expect(Activity::query()->where('subject_id', $user->id)->where('event', 'updated')->count())->toBe(0);

    $user->update(['name' => 'Amina Bensalem', 'status' => AccountStatus::Suspended]);
    $updated = Activity::query()->where('subject_id', $user->id)->where('event', 'updated')->sole();

    expect($updated->attribute_changes['attributes'])->toBe(['name' => 'Amina Bensalem', 'status' => 'suspended'])
        ->and($updated->attribute_changes['old'])->toBe(['name' => 'Amina Kacemi', 'status' => 'active']);
});

it('creates missing roles on the fly in factories', function (): void {
    RoleModel::query()->where('name', Role::Teacher->value)->delete();

    expect(User::factory()->teacher()->create()->isTeacher())->toBeTrue();
});
