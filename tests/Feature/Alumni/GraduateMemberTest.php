<?php

use App\Actions\Members\GraduateMember;
use App\Actions\Members\GraduationRefused;
use App\Actions\Members\RevertGraduation;
use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\User;
use App\Notifications\Members\MemberGraduated;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/*
 * Graduation and its reversal (App\Actions\Members\GraduateMember, RevertGraduation; ADR-045).
 */

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-11-16 10:00', 'Africa/Algiers'));
    Notification::fake();
    $this->admin = createUser(Role::Admin);
});

describe('graduating', function (): void {
    it('makes the student an alumnus and keeps the whole history', function (): void {
        $student = createUser(Role::Student, ['locale' => 'fr'], [
            'level' => AcademicLevel::M2,
            'student_id' => '202134001122',
            'bio' => 'Bénévole au club vert.',
            'skills' => ['Traduction'],
        ]);
        $cause = Cause::factory()->create();
        $student->causes()->attach($cause);
        $before = $student->profile->only(['level', 'student_id', 'faculty_id', 'department_id', 'bio', 'skills', 'institution_id']);

        app(GraduateMember::class)->handle($student, 2026, $this->admin);

        $profile = $student->fresh()->profile;

        expect($profile)
            ->member_type->toBe(MemberType::Alumni)
            ->graduation_year->toBe(2026)
            ->graduated_by->toBe($this->admin->id)
            ->and($profile->graduated_at?->equalTo(now()))->toBeTrue()
            ->and($profile->only(array_keys($before)))->toEqual($before)
            ->and($student->fresh())
            ->status->toBe(AccountStatus::Active)
            ->isStudent()->toBeTrue()
            ->isAlumni()->toBeTrue()
            ->and($student->fresh()->causes->modelKeys())->toBe([$cause->id])
            ->and($profile->graduatedBy?->is($this->admin))->toBeTrue();
    });

    it('writes one audit entry on the member with the year and the level', function (): void {
        $student = createUser(Role::Student, [], ['level' => AcademicLevel::L3]);

        app(GraduateMember::class)->handle($student, 2025, $this->admin);

        $activity = Activity::query()->where('event', GraduateMember::EVENT)->sole();

        expect($activity)
            ->subject_id->toBe($student->id)
            ->causer_id->toBe($this->admin->id)
            ->institution_id->toBe($student->institution_id)
            ->and($activity->getProperty('graduation_year'))->toBe(2025)
            ->and($activity->getProperty('level'))->toBe('l3')
            ->and(Activity::query()->where('event', 'updated')->where('subject_id', $student->id)->exists())->toBeFalse();
    });

    it('notifies the member in their language, by database and mail, after the commit', function (): void {
        $student = createUser(Role::Student, ['locale' => 'fr']);

        app(GraduateMember::class)->handle($student, 2026, $this->admin);

        Notification::assertSentTo(
            $student,
            MemberGraduated::class,
            fn (MemberGraduated $notification, array $channels, User $notifiable, ?string $locale): bool => $notification->graduationYear === 2026
                && $notification->afterCommit === true
                && $channels === ['database', 'mail']
                && $locale === 'fr',
        );
    });

    it('does not notify a member who cannot use the account', function (): void {
        $suspended = User::factory()->student()->suspended()->create();

        app(GraduateMember::class)->handle($suspended, 2026, $this->admin);

        expect($suspended->fresh()->isAlumni())->toBeTrue();
        Notification::assertNotSentTo($suspended, MemberGraduated::class);
    });

    it('refuses members who are not students', function (User $member): void {
        $typeBefore = $member->profile?->member_type;

        expect(fn () => app(GraduateMember::class)->handle($member, 2026, $this->admin))
            ->toThrow(GraduationRefused::class, __('alumni.refused.not_student'));

        expect($member->fresh()->profile?->member_type)->toBe($typeBefore)
            ->and(Activity::query()->where('event', GraduateMember::EVENT)->exists())->toBeFalse();
        Notification::assertNothingSent();
    })->with([
        'teacher' => fn (): User => createUser(Role::Teacher),
        'staff member' => fn (): User => createStaff(),
        'alumnus' => fn (): User => User::factory()->alumni(2024)->create(),
        'partner without profile' => fn (): User => createUser(Role::Partner),
    ]);

    it('refuses a deleted account', function (): void {
        $student = createUser(Role::Student);
        $student->delete();

        expect(fn () => app(GraduateMember::class)->handle($student, 2026, $this->admin))
            ->toThrow(GraduationRefused::class, __('alumni.refused.deleted'));

        expect($student->profile()->first()->member_type)->toBe(MemberType::Student);
    });

    it('refuses a year outside the accepted range', function (int $year): void {
        config(['asr.alumni.earliest_graduation_year' => 1970]);
        $student = createUser(Role::Student);

        expect(fn () => app(GraduateMember::class)->handle($student, $year, $this->admin))
            ->toThrow(GraduationRefused::class, __('alumni.refused.year_out_of_range', ['earliest' => 1970, 'latest' => 2027]));

        expect($student->fresh()->isAlumni())->toBeFalse();
    })->with([
        'before the earliest year' => 1969,
        'after next year' => 2028,
    ]);

    it('accepts the earliest year and next year', function (int $year): void {
        config(['asr.alumni.earliest_graduation_year' => 1970]);
        $student = createUser(Role::Student);

        app(GraduateMember::class)->handle($student, $year, $this->admin);

        expect($student->fresh()->profile->graduation_year)->toBe($year);
    })->with([1970, 2027]);

    it('refuses actors who may not graduate the member', function (User $actor): void {
        $student = createUser(Role::Student);

        expect(fn () => app(GraduateMember::class)->handle($student, 2026, $actor))
            ->toThrow(AuthorizationException::class);

        expect($student->fresh()->isAlumni())->toBeFalse();
        Notification::assertNothingSent();
    })->with([
        'teacher' => fn (): User => createUser(Role::Teacher),
        'student' => fn (): User => createUser(Role::Student),
        'institution admin of another institution' => fn (): User => createUser(Role::InstitutionAdmin, ['institution_id' => createInstitution()->id]),
    ]);

    it('lets an institution administrator graduate a student of their institution', function (): void {
        $student = createUser(Role::Student);
        $institutionAdmin = createUser(Role::InstitutionAdmin);

        app(GraduateMember::class)->handle($student, 2026, $institutionAdmin);

        expect($student->fresh()->profile)
            ->member_type->toBe(MemberType::Alumni)
            ->graduated_by->toBe($institutionAdmin->id);
    });
});

describe('reverting', function (): void {
    it('makes the alumnus a student again, clears the graduation and keeps the history', function (): void {
        $alumnus = User::factory()->alumni(2024)->create();
        $before = $alumnus->profile->only(['level', 'student_id', 'faculty_id', 'department_id']);

        app(RevertGraduation::class)->handle($alumnus, $this->admin);

        $profile = $alumnus->fresh()->profile;

        expect($profile)
            ->member_type->toBe(MemberType::Student)
            ->graduation_year->toBeNull()
            ->graduated_at->toBeNull()
            ->graduated_by->toBeNull()
            ->and($profile->only(array_keys($before)))->toEqual($before);

        $activity = Activity::query()->where('event', RevertGraduation::EVENT)->sole();

        expect($activity)
            ->subject_id->toBe($alumnus->id)
            ->causer_id->toBe($this->admin->id)
            ->and($activity->getProperty('graduation_year'))->toBe(2024);

        Notification::assertNothingSent();
    });

    it('refuses members who are not alumni', function (): void {
        $student = createUser(Role::Student);

        expect(fn () => app(RevertGraduation::class)->handle($student, $this->admin))
            ->toThrow(GraduationRefused::class, __('alumni.refused.not_alumni'));

        expect(Activity::query()->where('event', RevertGraduation::EVENT)->exists())->toBeFalse();
    });

    it('refuses actors who may not revert the graduation', function (): void {
        $alumnus = User::factory()->alumni(2024)->create();

        expect(fn () => app(RevertGraduation::class)->handle($alumnus, createUser(Role::Teacher)))
            ->toThrow(AuthorizationException::class);

        expect($alumnus->fresh()->isAlumni())->toBeTrue();
    });

    it('lets a reverted student graduate again', function (): void {
        $student = createUser(Role::Student);

        app(GraduateMember::class)->handle($student, 2025, $this->admin);
        app(RevertGraduation::class)->handle($student, $this->admin);
        app(GraduateMember::class)->handle($student, 2026, $this->admin);

        expect($student->fresh()->profile->graduation_year)->toBe(2026)
            ->and(Activity::query()->where('subject_id', $student->id)->whereIn('event', [GraduateMember::EVENT, RevertGraduation::EVENT])->orderBy('id')->pluck('event')->all())
            ->toBe([GraduateMember::EVENT, RevertGraduation::EVENT, GraduateMember::EVENT]);
    });
});
