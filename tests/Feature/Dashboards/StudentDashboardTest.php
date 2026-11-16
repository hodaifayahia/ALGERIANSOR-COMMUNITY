<?php

use App\Enums\Role;
use App\Models\Cause;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/*
 * "My hub" (App\Filament\Student\Pages\Dashboard), for students and staff members.
 */

it('greets the member according to the time of day, in their language', function (string $time, string $locale, string $greeting): void {
    $this->travelTo(Carbon::parse("2026-11-16 {$time}", 'Africa/Algiers'));
    $student = createUser(Role::Student, ['name_ar' => 'أمينة بن عيسى', 'name' => 'Amina Benaissa', 'locale' => $locale]);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSeeText($greeting);
})->with([
    'Arabic morning' => ['09:00', 'ar', 'صباح الخير، أمينة بن عيسى'],
    'French afternoon' => ['15:30', 'fr', 'Bon après-midi Amina Benaissa'],
    'English evening' => ['21:00', 'en', 'Good evening, Amina Benaissa'],
    'English small hours' => ['04:30', 'en', 'Good evening, Amina Benaissa'],
]);

it('shows the first level of the journey, the profile completion and the next steps', function (): void {
    $student = createUser(Role::Student, [], ['bio' => null, 'skills' => null]);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('dashboard.level.chip', ['level' => __('dashboard.level.levels.seed', [], 'ar')], 'ar'))
        ->assertSeeText(__('dashboard.level.levels.oasis', [], 'ar'))
        ->assertSee('aria-valuenow="0"', false)
        ->assertSeeText(__('dashboard.checklist.items.photo.label', [], 'ar'))
        ->assertSeeText(__('dashboard.next.items.profile.title', [], 'ar'))
        ->assertSeeText(__('dashboard.next.items.security.title', [], 'ar'))
        ->assertSeeText(__('dashboard.teasers.student.items.spaces.title', [], 'ar'));
});

it('counts the completed profile steps', function (): void {
    $student = createUser(Role::Student, [], ['bio' => 'Bénévole au club vert.', 'skills' => ['Traduction']]);
    $student->causes()->attach(Cause::factory()->create());

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee('aria-valuenow="67"', false);
});

it('reaches full completion with a photo, interests and a bio with skills, and stops suggesting the profile', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $student = User::factory()->student(['bio' => 'Bénévole au club vert.', 'skills' => ['Traduction']])->withTwoFactor()->create();
    $student->causes()->attach(Cause::factory()->create());
    $student->addMedia(UploadedFile::fake()->image('portrait.jpg', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee('aria-valuenow="100"', false)
        ->assertDontSeeText(__('dashboard.next.items.profile.title', [], 'ar'))
        ->assertDontSeeText(__('dashboard.next.items.security.title', [], 'ar'))
        ->assertSee($student->getFilamentAvatarUrl(), false);
});

it('lists the interests of the member', function (): void {
    $student = createUser(Role::Student);
    $student->causes()->attach(Cause::factory()->sdg(6)->create([
        'name' => ['ar' => 'المياه النظيفة والنظافة الصحية', 'fr' => 'Eau propre et assainissement', 'en' => 'Clean Water and Sanitation'],
        'short_name' => ['ar' => 'المياه النظيفة', 'fr' => 'Eau propre', 'en' => 'Clean Water'],
    ]));

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSeeText('المياه النظيفة')
        ->assertDontSeeText(__('dashboard.interests.empty.heading', [], 'ar'));
});

it('invites members without interests to choose some', function (): void {
    $student = createUser(Role::Student);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('dashboard.interests.empty.heading', [], 'ar'));
});

it('renders the hub of staff members', function (): void {
    $staff = createStaff();

    $this->actingAs($staff)
        ->get('/student')
        ->assertOk()
        ->assertSeeText(__('enums.member_type.staff', [], 'ar'));
});

it('escapes the names of the member', function (): void {
    $student = createUser(Role::Student, ['name_ar' => '<script>alert("xss")</script>']);

    $this->actingAs($student)
        ->get('/student')
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert("xss")</script>', false);
});
