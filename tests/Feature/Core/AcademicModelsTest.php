<?php

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

describe('faculties', function (): void {
    it('generates the slug from the French name and keeps it when the name changes', function (): void {
        $faculty = Faculty::factory()->create([
            'code' => 'FSECG',
            'name' => ['ar' => 'كلية العلوم الاقتصادية', 'fr' => 'Faculté des sciences économiques', 'en' => 'Faculty of Economics'],
        ]);

        expect($faculty->slug)->toBe('faculte-des-sciences-economiques');

        $faculty->update(['name' => ['ar' => 'كلية الاقتصاد', 'fr' => 'Faculté d’économie']]);

        expect($faculty->refresh()->slug)->toBe('faculte-des-sciences-economiques');
    });

    it('falls back to the code for the slug and keeps slugs unique', function (): void {
        $withoutFrench = Faculty::factory()->create(['code' => 'FST', 'name' => ['ar' => 'كلية العلوم والتكنولوجيا']]);
        $first = Faculty::factory()->create(['name' => ['ar' => 'أ', 'fr' => 'Faculté des lettres']]);
        $second = Faculty::factory()->create(['name' => ['ar' => 'ب', 'fr' => 'Faculté des lettres']]);

        expect($withoutFrench->slug)->toBe('fst')
            ->and($first->slug)->toBe('faculte-des-lettres')
            ->and($second->slug)->toBe('faculte-des-lettres-1');
    });

    it('falls back to Arabic for missing translations', function (): void {
        $faculty = Faculty::factory()->create(['name' => ['ar' => 'كلية الحقوق والعلوم السياسية', 'fr' => 'Faculté de droit']]);

        app()->setLocale('en');
        expect($faculty->name)->toBe('كلية الحقوق والعلوم السياسية');

        app()->setLocale('fr');
        expect($faculty->name)->toBe('Faculté de droit');
    });

    it('has departments, profiles and members', function (): void {
        $faculty = Faculty::factory()->create();
        $department = Department::factory()->for($faculty)->create();
        $student = User::factory()->student(['faculty_id' => $faculty->id, 'department_id' => $department->id])->create();
        $deleted = User::factory()->student(['faculty_id' => $faculty->id, 'department_id' => $department->id])->create();
        $deleted->delete();

        $faculty->load(['departments', 'profiles', 'members']);

        expect($faculty->departments->modelKeys())->toBe([$department->id])
            ->and($faculty->profiles)->toHaveCount(2)
            ->and($faculty->members->modelKeys())->toBe([$student->id])
            ->and($department->members()->pluck('users.id')->all())->toBe([$student->id]);
    });

    it('scopes active faculties in display order', function (): void {
        $second = Faculty::factory()->create(['sort_order' => 2]);
        $first = Faculty::factory()->create(['sort_order' => 1]);
        Faculty::factory()->inactive()->create(['sort_order' => 0]);

        expect(Faculty::query()->active()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id]);
    });

    it('logs changes with every translation', function (): void {
        $faculty = Faculty::factory()->create(['name' => ['ar' => 'كلية', 'fr' => 'Faculté']]);
        $faculty->update(['is_active' => false]);

        $created = Activity::query()->where('subject_type', $faculty->getMorphClass())->where('event', 'created')->sole();
        $updated = Activity::query()->where('subject_type', $faculty->getMorphClass())->where('event', 'updated')->sole();

        expect(json_decode((string) $created->attribute_changes['attributes']['name'], true))->toBe(['ar' => 'كلية', 'fr' => 'Faculté'])
            ->and($updated->attribute_changes['attributes'])->toBe(['is_active' => false]);
    });

    it('binds routes by uuid and rejects malformed identifiers', function (): void {
        $faculty = Faculty::factory()->create();

        expect(Str::isUuid($faculty->uuid))->toBeTrue()
            ->and($faculty->getRouteKey())->toBe($faculty->uuid)
            ->and((new Faculty)->resolveRouteBinding($faculty->uuid)?->is($faculty))->toBeTrue()
            ->and((new Faculty)->resolveRouteBinding($faculty->slug, 'slug')?->is($faculty))->toBeTrue();

        (new Faculty)->resolveRouteBinding('not-a-uuid');
    })->throws(ModelNotFoundException::class);
});

describe('departments', function (): void {
    it('generates a stable slug from the French name', function (): void {
        $department = Department::factory()->create([
            'name' => ['ar' => 'قسم العلوم التجارية', 'fr' => 'Département des sciences commerciales'],
        ]);

        $department->update(['name' => ['ar' => 'قسم التجارة', 'fr' => 'Département de commerce']]);

        expect($department->refresh()->slug)->toBe('departement-des-sciences-commerciales');
    });

    it('belongs to a faculty and reports whether members remain', function (): void {
        $department = Department::factory()->create();

        expect($department->faculty)->toBeInstanceOf(Faculty::class)
            ->and($department->hasMembers())->toBeFalse();

        UserProfile::factory()->create(['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);

        expect($department->hasMembers())->toBeTrue();
    });

    it('binds routes by uuid', function (): void {
        $department = Department::factory()->create();

        expect((new Department)->resolveRouteBinding($department->uuid)?->is($department))->toBeTrue();
    });
});

describe('causes', function (): void {
    it('keeps given slugs and generates missing ones from the English name', function (): void {
        $sdg = Cause::factory()->sdg(4)->create(['slug' => 'quality-education']);
        $local = Cause::factory()->create(['name' => ['ar' => 'التبرع بالدم', 'en' => 'Blood donation drives']]);

        expect($sdg->slug)->toBe('quality-education')
            ->and($sdg->isSdg())->toBeTrue()
            ->and($local->slug)->toBe('blood-donation-drives')
            ->and($local->isSdg())->toBeFalse();
    });

    it('resolves its Heroicon', function (): void {
        expect(Cause::factory()->make(['icon' => 'OutlinedHeart'])->heroicon())->toBe(Heroicon::OutlinedHeart)
            ->and(Cause::factory()->make(['icon' => 'NotAnIcon'])->heroicon())->toBeNull()
            ->and(Cause::factory()->make(['icon' => null])->heroicon())->toBeNull();
    });

    it('has interested users and active, ordered scopes', function (): void {
        $later = Cause::factory()->create(['sort_order' => 5]);
        $first = Cause::factory()->create(['sort_order' => 1]);
        Cause::factory()->inactive()->create(['sort_order' => 0]);
        $student = createUser(Role::Student);
        $student->causes()->attach($first);

        expect(Cause::query()->active()->ordered()->pluck('id')->all())->toBe([$first->id, $later->id])
            ->and($first->users()->pluck('users.id')->all())->toBe([$student->id]);
    });
});

describe('profiles', function (): void {
    it('casts its enums and skills', function (): void {
        $profile = UserProfile::factory()->create([
            'member_type' => 'student',
            'level' => 'm1',
            'visibility' => 'public',
            'skills' => ['القيادة', 'الخط العربي'],
        ])->refresh();

        expect($profile->member_type)->toBe(MemberType::Student)
            ->and($profile->level)->toBe(AcademicLevel::M1)
            ->and($profile->visibility)->toBe(ProfileVisibility::Public)
            ->and($profile->skills)->toBe(['القيادة', 'الخط العربي'])
            ->and($profile->user)->toBeInstanceOf(User::class)
            ->and($profile->department?->faculty_id)->toBe($profile->faculty_id);
    });

    it('defaults to platform visibility', function (): void {
        expect((new UserProfile)->visibility)->toBe(ProfileVisibility::Platform);
    });

    it('is complete when the academic details of the member type are filled in', function (Closure $makeProfile, bool $complete): void {
        expect($makeProfile()->isComplete())->toBe($complete);
    })->with([
        'student' => [fn (): UserProfile => UserProfile::factory()->student()->create(), true],
        'teacher' => [fn (): UserProfile => UserProfile::factory()->teacher()->create(), true],
        'student without level' => [fn (): UserProfile => UserProfile::factory()->student()->create(['level' => null]), false],
        'student without student id' => [fn (): UserProfile => UserProfile::factory()->student()->create(['student_id' => null]), false],
        'member without department' => [fn (): UserProfile => UserProfile::factory()->staff()->create(['department_id' => null]), false],
    ]);

    it('gives role states a profile consistent with the member type', function (): void {
        $student = User::factory()->student()->create()->profile;
        $teacher = User::factory()->teacher()->create()->profile;
        $staff = User::factory()->staff()->create()->profile;

        expect($student?->member_type)->toBe(MemberType::Student)
            ->and($student?->student_id)->toMatch('/^\d{4}47\d{6}$/')
            ->and($student?->employee_id)->toBeNull()
            ->and($teacher?->member_type)->toBe(MemberType::Teacher)
            ->and($teacher?->level)->toBeNull()
            ->and($teacher?->employee_id)->toStartWith('ENS-')
            ->and($staff?->member_type)->toBe(MemberType::Staff)
            ->and($staff?->employee_id)->toStartWith('ATS-')
            ->and($student?->isComplete())->toBeTrue()
            ->and($teacher?->isComplete())->toBeTrue()
            ->and($staff?->isComplete())->toBeTrue();
    });

    it('accepts profile overrides in role states', function (): void {
        $faculty = Faculty::factory()->create();
        $department = Department::factory()->for($faculty)->create();

        $student = User::factory()->student([
            'level' => AcademicLevel::Phd,
            'faculty_id' => $faculty->id,
            'department_id' => $department->id,
        ])->create();

        expect($student->profile?->level)->toBe(AcademicLevel::Phd)
            ->and($student->profile?->department_id)->toBe($department->id);
    });

    it('replaces the profile when another primary role state is applied', function (): void {
        $user = User::factory()->student()->teacher()->create()->load(['roles', 'profile']);

        expect($user->getRoleNames()->all())->toBe([Role::Teacher->value])
            ->and($user->profile?->member_type)->toBe(MemberType::Teacher)
            ->and(UserProfile::query()->where('user_id', $user->id)->count())->toBe(1);
    });
});
