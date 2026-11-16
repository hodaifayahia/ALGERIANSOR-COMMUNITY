<?php

use App\Actions\Account\ExportPersonalData;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountRejected;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;

/*
 * "Download my data" (App\Actions\Account\ExportPersonalData).
 * Activity scenarios start from an empty log: creating the members already writes "created" entries.
 */

it('exports the account, profile, causes, roles, consents and activity of the member', function (): void {
    $student = User::factory()->student(['bio' => 'Bénévole au club vert.', 'skills' => ['Traduction']])->create([
        'consent_version' => '2026-11',
    ]);
    $cause = Cause::factory()->sdg(13)->create();
    $student->causes()->attach($cause);

    $export = app(ExportPersonalData::class)->handle($student);

    expect($export)->toHaveKeys(['meta', 'account', 'profile', 'causes', 'roles', 'consents', 'activity', 'notifications'])
        ->and($export['meta']['format'])->toBe(ExportPersonalData::FORMAT)
        ->and($export['account'])->toMatchArray([
            'uuid' => $student->uuid,
            'email' => $student->email,
            'name' => $student->name,
            'name_ar' => $student->name_ar,
            'status' => 'active',
            'two_factor_enabled' => false,
        ])
        ->and($export['profile'])->toMatchArray([
            'member_type' => 'student',
            'bio' => 'Bénévole au club vert.',
            'skills' => ['Traduction'],
        ])
        ->and($export['causes'])->toHaveCount(1)
        ->and($export['causes'][0])->toMatchArray(['slug' => 'sdg-13', 'sdg_number' => 13])
        ->and($export['roles'])->toBe([Role::Student->value])
        ->and($export['consents']['consent_version'])->toBe('2026-11');
});

it('describes the profile photo without exporting the file or its storage path', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $student = createUser(Role::Student);
    $media = $student->addMedia(UploadedFile::fake()->image('portrait.jpg', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);

    $export = app(ExportPersonalData::class)->handle($student->refresh());
    $json = (string) json_encode($export, JSON_UNESCAPED_SLASHES);

    expect($export['account']['avatar'])->toMatchArray(['file_name' => 'portrait.jpg', 'mime_type' => 'image/jpeg'])
        ->and($json)->not->toContain((string) $media->getPathRelativeToRoot());
});

it('never exports secrets', function (): void {
    $student = User::factory()->student()->withTwoFactor()->create();
    $student->createToken('mobile');
    $raw = $student->refresh()->getAttributes();

    $json = (string) json_encode(app(ExportPersonalData::class)->handle($student), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    expect($json)
        ->not->toContain((string) $raw['password'])
        ->not->toContain((string) $raw['remember_token'])
        ->not->toContain((string) $raw['two_factor_secret'])
        ->not->toContain((string) $raw['two_factor_recovery_codes'])
        ->not->toContain('"password"')
        ->not->toContain('two_factor_secret')
        ->and(json_decode($json, true)['account']['two_factor_enabled'])->toBeTrue();
});

it('exports the changes made to the member account without naming who made them', function (): void {
    $student = createUser(Role::Student);
    $admin = User::factory()->admin()->create(['name' => 'Admin Person']);
    Activity::query()->delete();

    activity()
        ->performedOn($student)
        ->causedBy($admin)
        ->event('updated')
        ->withChanges([
            'attributes' => ['name' => 'Amina Benaissa', 'password' => 'leaked-hash'],
            'old' => ['name' => 'Amina Ben Aissa', 'password' => 'older-hash'],
        ])
        ->log('updated');

    $export = app(ExportPersonalData::class)->handle($student);
    $json = (string) json_encode($export, JSON_UNESCAPED_UNICODE);

    expect($export['activity'])->toHaveCount(1)
        ->and($export['activity'][0])->toMatchArray([
            'event' => 'updated',
            'about' => 'your_account',
            'performed_by' => 'another_member',
            'changes' => [
                'attributes' => ['name' => 'Amina Benaissa'],
                'old' => ['name' => 'Amina Ben Aissa'],
            ],
        ])
        ->and($json)->not->toContain('Admin Person')
        ->not->toContain($admin->email)
        ->not->toContain('leaked-hash');
});

it('never exports the data of other members changed by the member', function (): void {
    $admin = User::factory()->admin()->create();
    $otherMember = createUser(Role::Student, ['email' => 'karim.other@univ-ghardaia.dz', 'name' => 'Karim Other']);
    $faculty = Faculty::factory()->create();
    Activity::query()->delete();

    activity()
        ->performedOn($otherMember)
        ->causedBy($admin)
        ->event('updated')
        ->withChanges(['attributes' => ['email' => 'karim.other@univ-ghardaia.dz'], 'old' => ['email' => 'karim@univ-ghardaia.dz']])
        ->log('updated');

    activity()
        ->performedOn($faculty)
        ->causedBy($admin)
        ->event('created')
        ->log('created');

    $export = app(ExportPersonalData::class)->handle($admin);
    $json = (string) json_encode($export, JSON_UNESCAPED_UNICODE);

    expect($export['activity'])->toHaveCount(2)
        ->and($export['activity'][0])->toMatchArray(['about' => 'user', 'performed_by' => 'you', 'changes' => null])
        ->and($export['activity'][1])->toMatchArray(['about' => 'faculty', 'performed_by' => 'you'])
        ->and($json)->not->toContain('karim')
        ->not->toContain('Karim Other');
});

it('does not attribute to the member the changes an administrator made while signed in as them', function (): void {
    $student = createUser(Role::Student);
    $admin = createUser(Role::Admin);
    Activity::query()->delete();

    activity()
        ->performedOn($student)
        ->causedBy($student)
        ->withProperties(['impersonated_by' => $admin->id])
        ->event('updated')
        ->log('updated');

    $export = app(ExportPersonalData::class)->handle($student);
    $json = (string) json_encode($export, JSON_UNESCAPED_UNICODE);

    expect($export['activity'])->toHaveCount(1)
        ->and($export['activity'][0]['performed_by'])->toBe('another_member')
        ->and($json)->not->toContain('impersonated_by');
});

it('only exports the activity entries of the member', function (): void {
    $student = createUser(Role::Student);
    $otherStudent = createUser(Role::Student);
    Activity::query()->delete();

    activity()->performedOn($otherStudent)->causedBy($otherStudent)->event('updated')->log('updated');

    expect(app(ExportPersonalData::class)->handle($student)['activity'])->toBe([]);
});

it('exports the reason of each decision about the member account, never one about another member', function (): void {
    $student = createUser(Role::Student);
    $admin = createUser(Role::Admin);
    Activity::query()->delete();
    $workflow = app(AccountStatusWorkflow::class);

    $workflow->suspend($student, $admin, 'مخالفة ميثاق المجتمع.');
    $workflow->reactivate($student, $admin, 'انتهت مدة التعليق.');

    $export = app(ExportPersonalData::class)->handle($student->refresh());
    $adminJson = (string) json_encode(app(ExportPersonalData::class)->handle($admin), JSON_UNESCAPED_UNICODE);

    expect($export['activity'])->toHaveCount(2)
        ->and($export['activity'][0])->toMatchArray([
            'event' => 'suspended',
            'about' => 'your_account',
            'performed_by' => 'another_member',
            'reason' => 'مخالفة ميثاق المجتمع.',
        ])
        ->and($export['activity'][1])->toMatchArray(['event' => 'reactivated', 'reason' => 'انتهت مدة التعليق.'])
        ->and($export['account'])->toMatchArray(['status' => 'active', 'status_reason' => null])
        ->and($export['account']['status_changed_at'])->toBeString()
        ->and($adminJson)->not->toContain('مخالفة ميثاق المجتمع.')
        ->not->toContain('انتهت مدة التعليق.');
});

it('exports the notifications of the member, with the text of those about their own account only', function (): void {
    $teacher = createUser(Role::Teacher, ['locale' => 'fr']);
    $admin = createUser(Role::Admin, ['locale' => 'fr']);
    $pending = User::factory()->teacher()->pending()->create(['name' => 'Youcef Bahmed', 'name_ar' => 'يوسف باحمد']);

    $teacher->notifyNow(new TeacherAccountRejected('Pièces justificatives manquantes.'), ['database']);
    $teacher->unreadNotifications->markAsRead();
    $admin->notifyNow(new NewTeacherAwaitingApproval($pending), ['database']);

    $teacherNotifications = app(ExportPersonalData::class)->handle($teacher)['notifications'];
    $adminExport = app(ExportPersonalData::class)->handle($admin);
    $adminJson = (string) json_encode($adminExport, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    expect($teacherNotifications)->toHaveCount(1)
        ->and($teacherNotifications[0])->toMatchArray([
            'type' => 'teacher_account_rejected',
            'title' => __('admin.notifications.account_rejected.title', [], 'fr'),
        ])
        ->and($teacherNotifications[0]['body'])->toContain('Pièces justificatives manquantes.')
        ->and($teacherNotifications[0]['received_at'])->toBeString()
        ->and($teacherNotifications[0]['read_at'])->toBeString()
        ->and($adminExport['notifications'])->toHaveCount(1)
        ->and($adminExport['notifications'][0])->toMatchArray([
            'type' => 'new_teacher_awaiting_approval',
            'title' => null,
            'body' => null,
            'read_at' => null,
        ])
        ->and($adminJson)->not->toContain('Youcef Bahmed')
        ->not->toContain('يوسف باحمد')
        ->not->toContain($pending->email)
        ->not->toContain($pending->uuid);
});
