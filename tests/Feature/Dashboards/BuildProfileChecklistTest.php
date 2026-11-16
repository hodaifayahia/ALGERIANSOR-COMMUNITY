<?php

use App\Actions\Account\BuildProfileChecklist;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * The profile-completion checklist of the hubs (App\Actions\Account\BuildProfileChecklist).
 */

beforeEach(function (): void {
    Filament::setCurrentPanel('student');
});

it('starts at zero for a bare profile', function (): void {
    $student = createUser(Role::Student, [], ['bio' => null, 'skills' => null]);

    $checklist = app(BuildProfileChecklist::class)->handle($student);

    expect($checklist)->toMatchArray(['completed' => 0, 'total' => 3, 'percentage' => 0])
        ->and(array_column($checklist['items'], 'key'))->toBe(['photo', 'interests', 'about', 'two_factor']);
});

it('needs both a bio and a skill for the about step', function (?string $bio, ?array $skills, bool $isDone): void {
    $student = createUser(Role::Student, [], ['bio' => $bio, 'skills' => $skills]);

    $items = collect(app(BuildProfileChecklist::class)->handle($student)['items'])->keyBy('key');

    expect($items['about']['done'])->toBe($isDone);
})->with([
    'bio and skills' => ['Bénévole au club vert.', ['Traduction'], true],
    'bio only' => ['Bénévole au club vert.', null, false],
    'skills only' => [null, ['Traduction'], false],
]);

it('completes with a photo, interests and the about step, two-factor authentication being optional', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $student = createUser(Role::Student, [], ['bio' => 'Bénévole au club vert.', 'skills' => ['Traduction']]);
    $student->causes()->attach(Cause::factory()->create());
    $student->addMedia(UploadedFile::fake()->image('portrait.jpg', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);

    $checklist = app(BuildProfileChecklist::class)->handle($student->refresh());
    $twoFactor = collect($checklist['items'])->firstWhere('key', 'two_factor');

    expect($checklist)->toMatchArray(['completed' => 3, 'total' => 3, 'percentage' => 100])
        ->and($twoFactor)->toMatchArray(['done' => false, 'optional' => true]);
});

it('gives alumni the same steps as students, without a current level', function (): void {
    $alumnus = User::factory()->alumni(2025)->create();
    $alumnus->profile->forceFill(['bio' => null, 'skills' => null, 'level' => null, 'student_id' => null])->save();

    $checklist = app(BuildProfileChecklist::class)->handle($alumnus->refresh());

    expect($checklist)->toMatchArray(['completed' => 0, 'total' => 3, 'percentage' => 0])
        ->and(array_column($checklist['items'], 'key'))->toBe(['photo', 'interests', 'about', 'two_factor']);
});

it('counts the kept faculty and department as the academic details of alumni', function (?string $level, bool $hasDepartment, bool $isDone): void {
    $alumnus = User::factory()->alumni(2025)->create();
    $department = Department::factory()->create();
    $alumnus->profile->forceFill([
        'level' => $level,
        'student_id' => null,
        'faculty_id' => $department->faculty_id,
        'department_id' => $hasDepartment ? $department->id : null,
    ])->save();

    $academic = collect(app(BuildProfileChecklist::class)->handle($alumnus->refresh(), includeAcademicDetails: true)['items'])
        ->firstWhere('key', 'academic');

    expect($academic['done'])->toBe($isDone);
})->with([
    'faculty and department, no level or student number' => [null, true, true],
    'faculty, department and the level at graduation' => ['m2', true, true],
    'no department' => [null, false, false],
]);

it('adds the academic details for teachers', function (): void {
    Filament::setCurrentPanel('teacher');
    $teacher = createUser(Role::Teacher, [], ['department_id' => null]);

    $checklist = app(BuildProfileChecklist::class)->handle($teacher, includeAcademicDetails: true);
    $academic = collect($checklist['items'])->firstWhere('key', 'academic');

    expect($checklist['total'])->toBe(4)
        ->and($academic)->toMatchArray(['done' => false, 'optional' => false]);
});
