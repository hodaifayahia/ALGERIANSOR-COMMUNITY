<?php

namespace App\Support\Community;

use App\Enums\Role;
use App\Enums\SpaceAccess;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Settings\FeatureSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Who takes part in the community and in which spaces (Phase 4 contract §5.1, ADR P4-C). Registered as a scoped
 * singleton (CommunityServiceProvider): memberships are memoised per request/job; call forget() after writing a
 * membership.
 *
 * Participants are active members with an institution whose primary role is teacher or student (staff and alumni
 * included) while the `community` module is on. Partners and administrators never participate.
 */
final class CommunityAccess
{
    /**
     * Memoised memberships: "user id:space id" => row, or false when the user has none.
     *
     * @var array<string, SpaceMember|false>
     */
    private array $memberships = [];

    public function canParticipate(User $user): bool
    {
        if (! $user->isActive() || $user->institution_id === null) {
            return false;
        }

        if (! in_array($user->primaryRole(), [Role::Teacher, Role::Student], true)) {
            return false;
        }

        return (bool) FeatureSettings::valueOrDefault('community');
    }

    /**
     * The user's row in the space (any status), memoised.
     */
    public function membership(User $user, Space $space): ?SpaceMember
    {
        $key = $this->key($user, $space);

        if (! array_key_exists($key, $this->memberships)) {
            $this->memberships[$key] = SpaceMember::query()
                ->where('space_id', $space->getKey())
                ->where('user_id', $user->getKey())
                ->first() ?? false;
        }

        $membership = $this->memberships[$key];

        return $membership === false ? null : $membership;
    }

    /**
     * Loads the user's memberships of many spaces in one query (cards, lists).
     *
     * @param  iterable<Space>  $spaces
     */
    public function preload(User $user, iterable $spaces): void
    {
        $missing = [];

        foreach ($spaces as $space) {
            if (! array_key_exists($this->key($user, $space), $this->memberships)) {
                $missing[(int) $space->getKey()] = $space;
            }
        }

        if ($missing === []) {
            return;
        }

        $rows = SpaceMember::query()
            ->where('user_id', $user->getKey())
            ->whereIn('space_id', array_keys($missing))
            ->get()
            ->keyBy('space_id');

        foreach ($missing as $spaceId => $space) {
            $this->memberships[$this->key($user, $space)] = $rows->get($spaceId) ?? false;
        }
    }

    /**
     * Drops the memoised memberships (of one space, or all). Call after every membership write.
     */
    public function forget(?Space $space = null): void
    {
        if ($space === null) {
            $this->memberships = [];

            return;
        }

        $suffix = ':'.$space->getKey();

        foreach (array_keys($this->memberships) as $key) {
            if (str_ends_with($key, $suffix)) {
                unset($this->memberships[$key]);
            }
        }
    }

    public function isActiveMember(User $user, Space $space): bool
    {
        return $this->membership($user, $space)?->isActive() ?? false;
    }

    /**
     * Active owner or moderator of the space.
     */
    public function isModerator(User $user, Space $space): bool
    {
        return $this->membership($user, $space)?->isModerator() ?? false;
    }

    public function isOwner(User $user, Space $space): bool
    {
        return $this->membership($user, $space)?->isOwner() ?? false;
    }

    public function isBanned(User $user, Space $space): bool
    {
        return $this->membership($user, $space)?->isBanned() ?? false;
    }

    public function isMuted(User $user, Space $space): bool
    {
        return $this->membership($user, $space)?->isMuted() ?? false;
    }

    /**
     * Ids of the spaces the user may see (SpacePolicy::view for participants): open and request spaces of their
     * institution they are not banned from, plus invite-only spaces where they are active or invited. A sub-select
     * for whereIn(); empty for non-participants.
     */
    public function visibleSpaceIdsQuery(User $user): Builder
    {
        $query = DB::table('spaces')->select('spaces.id')->whereNull('spaces.deleted_at');

        if (! $this->canParticipate($user)) {
            return $query->whereRaw('1 = 0');
        }

        $userId = (int) $user->getKey();

        return $query
            ->where('spaces.institution_id', $user->institution_id)
            ->where(function (Builder $query) use ($userId): void {
                $query
                    ->where(function (Builder $query) use ($userId): void {
                        $query->where('spaces.access', '!=', SpaceAccess::Invite->value)
                            ->whereNotIn('spaces.id', $this->membershipSpaceIds($userId, [SpaceMemberStatus::Banned]));
                    })
                    ->orWhereIn('spaces.id', $this->membershipSpaceIds($userId, [SpaceMemberStatus::Active, SpaceMemberStatus::Invited]));
            });
    }

    /**
     * Ids of the spaces where the user is an active member (sub-select).
     */
    public function memberSpaceIdsQuery(User $user): Builder
    {
        return $this->membershipSpaceIds((int) $user->getKey(), [SpaceMemberStatus::Active]);
    }

    /**
     * Ids of the spaces the user moderates as an active owner or moderator (sub-select).
     */
    public function moderatedSpaceIdsQuery(User $user): Builder
    {
        return $this->membershipSpaceIds((int) $user->getKey(), [SpaceMemberStatus::Active])
            ->whereIn('space_members.role', [SpaceRole::Owner->value, SpaceRole::Moderator->value]);
    }

    /**
     * @param  list<SpaceMemberStatus>  $statuses
     */
    private function membershipSpaceIds(int $userId, array $statuses): Builder
    {
        return DB::table('space_members')
            ->select('space_members.space_id')
            ->where('space_members.user_id', $userId)
            ->whereIn('space_members.status', array_map(static fn (SpaceMemberStatus $status): string => $status->value, $statuses));
    }

    private function key(User $user, Space $space): string
    {
        return $user->getKey().':'.$space->getKey();
    }
}
