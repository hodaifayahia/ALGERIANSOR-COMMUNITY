<?php

namespace App\Actions\Members;

use App\Enums\MemberType;
use App\Models\User;
use App\Models\UserProfile;
use App\Notifications\Members\MemberGraduated;
use App\Support\Alumni\GraduationYear;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Records a student's graduation (ADR-045, contract D13): the member type becomes alumni and the graduation year,
 * date and recording administrator are stored. Everything else is kept as history: level, student number, faculty,
 * department, causes, skills, roles (alumni keep the student role and the `/student` panel) and the account status.
 *
 * One audit entry is written on the member (`graduated`, with the graduation year and the level at graduation) instead
 * of a generic "updated" entry, and active members are told (database + mail, queued after commit, in their language).
 *
 * Later phases build on the alumni member type through `User::isAlumni()` and `UserProfile::alumni()`: mentoring and
 * opportunity posting (Phase 12) and alumni spaces (Phase 4) add their own permissions then.
 */
class GraduateMember
{
    public const string EVENT = 'graduated';

    /**
     * @throws GraduationRefused when the member is deleted, not a student, or the year is outside the accepted range
     * @throws AuthorizationException when the actor may not graduate this member (UserPolicy::graduate)
     */
    public function handle(User $member, int $graduationYear, User $actor): void
    {
        if ($member->trashed()) {
            throw GraduationRefused::deleted();
        }

        if (! GraduationYear::isAllowed($graduationYear)) {
            throw GraduationRefused::yearOutOfRange(GraduationYear::earliest(), GraduationYear::latest());
        }

        if (self::currentProfileOf($member)?->member_type !== MemberType::Student) {
            throw GraduationRefused::notAStudent();
        }

        Gate::forUser($actor)->authorize('graduate', $member);

        $profile = DB::transaction(function () use ($member, $graduationYear, $actor): UserProfile {
            // Re-read under a row lock: two administrators graduating the same student write one graduation only.
            $profile = self::currentProfileOf($member, lock: true);

            if ($profile?->member_type !== MemberType::Student) {
                throw GraduationRefused::notAStudent();
            }

            $profile->forceFill([
                'member_type' => MemberType::Alumni,
                'graduation_year' => $graduationYear,
                'graduated_at' => now(),
                'graduated_by' => $actor->getKey(),
            ])->save();

            activity()
                ->performedOn($member)
                ->causedBy($actor)
                ->event(self::EVENT)
                ->withProperties([
                    'graduation_year' => $graduationYear,
                    'level' => $profile->level?->value,
                ])
                ->log(self::EVENT);

            return $profile;
        });

        $member->setRelation('profile', $profile);

        if ($member->isActive()) {
            $member->notify(new MemberGraduated($graduationYear));
        }
    }

    /**
     * The member's profile as stored now. Read without the institution scope on purpose: the actor's right to act was
     * checked by UserPolicy (User::canManageAccountOf()), and the read must not depend on a national administrator's
     * switched view.
     */
    public static function currentProfileOf(User $member, bool $lock = false): ?UserProfile
    {
        return UserProfile::withoutInstitutionScope()
            ->where('user_id', $member->getKey())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }
}
