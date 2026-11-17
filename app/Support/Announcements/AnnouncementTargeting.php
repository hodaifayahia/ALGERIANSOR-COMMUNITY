<?php

namespace App\Support\Announcements;

use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Enums\SpaceMemberStatus;
use App\Models\Announcement;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Who an announcement reaches (ADR P56-I). Members are active accounts of the announcement's institution (any
 * institution for a national one). The audiences `all`, `faculty`, `department`, `level` and `space` reach teachers
 * and students (staff and alumni included); `role` reaches the members holding one of the chosen roles (partners
 * included, ADR P56-H). includes(), audienceQuery() and visibleTo() express the same rules (tests compare them).
 */
final class AnnouncementTargeting
{
    /**
     * Primary roles reached by every audience but `role`.
     *
     * @var list<Role>
     */
    public const array MEMBER_ROLES = [Role::Teacher, Role::Student];

    /**
     * Whether the announcement is active (published, not expired, not deleted) and the member is in its audience.
     */
    public function includes(User $user, Announcement $announcement): bool
    {
        if ($announcement->trashed() || ! $announcement->isActive() || ! $user->isActive()) {
            return false;
        }

        return $this->audienceQuery($announcement)->whereKey($user->getKey())->exists();
    }

    /**
     * The active members in the announcement's audience, whatever its dates.
     *
     * @return Builder<User>
     */
    public function audienceQuery(Announcement $announcement): Builder
    {
        $query = User::query()->withoutGlobalScope(InstitutionScope::class)->active();

        if ($announcement->institution_id !== null) {
            $query->where('users.institution_id', $announcement->institution_id);
        }

        if ($announcement->audience === AnnouncementAudience::Role) {
            $roles = array_values(array_filter(
                (array) $announcement->audience_roles,
                static fn (mixed $role): bool => is_string($role) && Role::tryFrom($role) !== null,
            ));

            return $roles === [] ? $query->whereRaw('1 = 0') : $query->role($roles);
        }

        $query->role(array_map(static fn (Role $role): string => $role->value, self::MEMBER_ROLES));

        return match ($announcement->audience) {
            AnnouncementAudience::All => $query,
            AnnouncementAudience::Faculty => $query->whereIn('users.id', $this->profileUserIds('faculty_id', $announcement->faculty_id)),
            AnnouncementAudience::Department => $query->whereIn('users.id', $this->profileUserIds('department_id', $announcement->department_id)),
            AnnouncementAudience::Level => $query->whereIn('users.id', DB::table('user_profiles')
                ->select('user_id')
                ->whereIn('level', array_values(array_filter((array) $announcement->audience_levels, 'is_string')))),
            AnnouncementAudience::Space => $query->whereIn('users.id', DB::table('space_members')
                ->select('space_members.user_id')
                ->join('spaces', 'spaces.id', '=', 'space_members.space_id')
                ->whereNull('spaces.deleted_at')
                ->where('space_members.space_id', $announcement->space_id ?? 0)
                ->where('space_members.status', SpaceMemberStatus::Active->value)),
        };
    }

    /**
     * Active announcements whose audience includes the member (newest first is up to the caller).
     *
     * @return Builder<Announcement>
     */
    public function visibleTo(User $user): Builder
    {
        $query = Announcement::query()->withoutGlobalScope(InstitutionScope::class)->active();

        if (! $user->isActive()) {
            return $query->whereRaw('1 = 0');
        }

        $user->loadMissing(['profile', 'roles']);

        $query->where(function (Builder $query) use ($user): void {
            $query->whereNull('announcements.institution_id');

            if ($user->institution_id !== null) {
                $query->orWhere('announcements.institution_id', $user->institution_id);
            }
        });

        $roleNames = $user->getRoleNames()->filter(static fn (mixed $name): bool => is_string($name))->values()->all();
        $isMember = in_array($user->primaryRole(), self::MEMBER_ROLES, true);
        $profile = $user->profile;
        $userId = (int) $user->getKey();

        return $query->where(function (Builder $query) use ($roleNames, $isMember, $profile, $userId): void {
            $query->where(function (Builder $query) use ($roleNames): void {
                $query->where('announcements.audience', AnnouncementAudience::Role->value)
                    ->where(function (Builder $query) use ($roleNames): void {
                        $query->whereRaw('1 = 0');

                        foreach ($roleNames as $role) {
                            $query->orWhereJsonContains('announcements.audience_roles', $role);
                        }
                    });
            });

            if (! $isMember) {
                return;
            }

            $query->orWhere('announcements.audience', AnnouncementAudience::All->value);

            if ($profile?->faculty_id !== null) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('announcements.audience', AnnouncementAudience::Faculty->value)
                    ->where('announcements.faculty_id', $profile->faculty_id));
            }

            if ($profile?->department_id !== null) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('announcements.audience', AnnouncementAudience::Department->value)
                    ->where('announcements.department_id', $profile->department_id));
            }

            if ($profile?->level !== null) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('announcements.audience', AnnouncementAudience::Level->value)
                    ->whereJsonContains('announcements.audience_levels', $profile->level->value));
            }

            $query->orWhere(fn (Builder $query) => $query
                ->where('announcements.audience', AnnouncementAudience::Space->value)
                ->whereIn('announcements.space_id', DB::table('space_members')
                    ->select('space_members.space_id')
                    ->join('spaces', 'spaces.id', '=', 'space_members.space_id')
                    ->whereNull('spaces.deleted_at')
                    ->where('space_members.user_id', $userId)
                    ->where('space_members.status', SpaceMemberStatus::Active->value)));
        });
    }

    private function profileUserIds(string $column, ?int $value): QueryBuilder
    {
        return DB::table('user_profiles')->select('user_id')->where($column, $value ?? 0);
    }
}
