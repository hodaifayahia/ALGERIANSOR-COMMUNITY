<?php

namespace App\Actions\Members;

use App\Enums\MemberType;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Reverts a graduation recorded by mistake (ADR-045): the member type goes back to student and the graduation year,
 * date and recording administrator are cleared. The academic history was never touched, so nothing else changes.
 *
 * One audit entry is written on the member (`graduation_reverted`, with the year that was cleared). The member is not
 * notified: the correction restores what they had before.
 */
class RevertGraduation
{
    public const string EVENT = 'graduation_reverted';

    /**
     * @throws GraduationRefused when the member is not an alumnus
     * @throws AuthorizationException when the actor may not revert this graduation (UserPolicy::revertGraduation)
     */
    public function handle(User $member, User $actor): void
    {
        if (GraduateMember::currentProfileOf($member)?->member_type !== MemberType::Alumni) {
            throw GraduationRefused::notAlumni();
        }

        Gate::forUser($actor)->authorize('revertGraduation', $member);

        $profile = DB::transaction(function () use ($member, $actor): UserProfile {
            $profile = GraduateMember::currentProfileOf($member, lock: true);

            if ($profile?->member_type !== MemberType::Alumni) {
                throw GraduationRefused::notAlumni();
            }

            $graduationYear = $profile->graduation_year;

            $profile->forceFill([
                'member_type' => MemberType::Student,
                'graduation_year' => null,
                'graduated_at' => null,
                'graduated_by' => null,
            ])->save();

            activity()
                ->performedOn($member)
                ->causedBy($actor)
                ->event(self::EVENT)
                ->withProperties(['graduation_year' => $graduationYear])
                ->log(self::EVENT);

            return $profile;
        });

        $member->setRelation('profile', $profile);
    }
}
