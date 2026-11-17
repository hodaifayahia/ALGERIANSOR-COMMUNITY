<?php

namespace App\Support\Community;

use App\Enums\ClubOffice;
use App\Enums\MuteDuration;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\SpaceInvitationReceived;
use BackedEnum;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Space creation and membership transitions (Phase 4 contract §6). Every write authorises the actor through the
 * SpacePolicy, runs in a transaction, forgets the memoised memberships of the space and throws CommunityException
 * on business refusals. Bans, unbans, mutes, role changes and ownership transfers are audited on the space (§10).
 *
 * Rules shared by the moderation writes (mute, ban, remove): nobody acts on themselves or on the owner, and only the
 * owner or an administrator acts on a coordinator.
 */
final class SpaceMembership
{
    public function __construct(
        private readonly CommunityAccess $access,
        private readonly CommunityContent $content,
        private readonly CommunityRateLimits $rateLimits,
    ) {}

    /**
     * Creates a space with its owner as the first active member.
     *
     * Without `institution_id` this is a member creating their own space: they must be allowed to create spaces, the
     * space is an ordinary one (clubs are created in /admin, ADR P4-K) in their institution. With `institution_id`
     * the caller is the admin resource, which has authorised the administrator; the owner must then take part in the
     * community of that institution.
     *
     * @param  array<string, mixed>  $attributes  kind, access, name, description, rules[, institution_id]
     *
     * @throws AuthorizationException|ValidationException|CommunityException
     */
    public function createSpace(User $owner, array $attributes): Space
    {
        $byAdministrator = array_key_exists('institution_id', $attributes) && $attributes['institution_id'] !== null;

        if (! $byAdministrator) {
            Gate::forUser($owner)->authorize('create', Space::class);
        }

        $institutionId = $byAdministrator ? (int) $attributes['institution_id'] : (int) $owner->institution_id;

        if (! $this->access->canParticipate($owner) || (int) $owner->institution_id !== $institutionId) {
            throw $this->refusal('owner_not_participant');
        }

        $name = $this->content->checkPlain($this->string($attributes['name'] ?? null), 'name', 120);

        if ($name === null) {
            throw ValidationException::withMessages(['name' => __('spaces.errors.name_required')]);
        }

        $kind = $byAdministrator
            ? ($this->enum(SpaceKind::class, $attributes['kind'] ?? null) ?? SpaceKind::Community)
            : SpaceKind::Community;

        $space = DB::transaction(function () use ($owner, $attributes, $institutionId, $name, $kind): Space {
            $space = Space::query()->create([
                'institution_id' => $institutionId,
                'kind' => $kind,
                'access' => $this->enum(SpaceAccess::class, $attributes['access'] ?? null) ?? SpaceAccess::Open,
                'name' => $name,
                'description' => $this->content->checkPlain(
                    $this->string($attributes['description'] ?? null),
                    'description',
                    (int) config('asr.community.space_description_max', 1000),
                ),
                'rules' => $this->content->checkPlain(
                    $this->string($attributes['rules'] ?? null),
                    'rules',
                    (int) config('asr.community.space_rules_max', 3000),
                ),
                'created_by' => $owner->getKey(),
            ]);

            SpaceMember::query()->create([
                'space_id' => $space->getKey(),
                'user_id' => $owner->getKey(),
                'role' => SpaceRole::Owner,
                'status' => SpaceMemberStatus::Active,
                'joined_at' => now(),
            ]);

            return $space;
        });

        $this->access->forget($space);

        return $space;
    }

    /**
     * Joins an open space (active at once) or asks to join a space on request (pending; the owner and coordinators
     * are notified). Invite-only spaces cannot be joined.
     */
    public function join(User $user, Space $space): SpaceMember
    {
        $ability = $space->access === SpaceAccess::Request ? 'requestToJoin' : 'join';
        Gate::forUser($user)->authorize($ability, $space);

        $pending = $space->access === SpaceAccess::Request;

        $membership = DB::transaction(fn (): SpaceMember => SpaceMember::query()->create([
            'space_id' => $space->getKey(),
            'user_id' => $user->getKey(),
            'role' => SpaceRole::Member,
            'status' => $pending ? SpaceMemberStatus::Pending : SpaceMemberStatus::Active,
            'joined_at' => $pending ? null : now(),
        ]));

        $this->access->forget($space);

        if ($pending) {
            $recipients = $this->moderatorsOf($space)->reject(fn (User $moderator): bool => $moderator->is($user));
            Notification::send($recipients, new MembershipRequested($membership, $space, $user));
        }

        return $membership;
    }

    /**
     * Leaves the space (active members other than the owner), or withdraws one's own pending request.
     */
    public function leave(User $user, Space $space): void
    {
        $membership = $this->access->membership($user, $space);

        if ($membership?->status !== SpaceMemberStatus::Pending) {
            Gate::forUser($user)->authorize('leave', $space);
        }

        DB::transaction(fn () => SpaceMember::query()->whereKey($membership?->getKey())->delete());

        $this->access->forget($space);
    }

    public function approve(User $actor, SpaceMember $request): SpaceMember
    {
        $space = $this->spaceOf($request);
        Gate::forUser($actor)->authorize('manageMembers', $space);
        $this->assertStatus($request, SpaceMemberStatus::Pending);

        DB::transaction(fn () => $request->forceFill([
            'status' => SpaceMemberStatus::Active,
            'joined_at' => now(),
        ])->save());

        $this->access->forget($space);

        $requester = $request->user;

        if ($requester !== null && ! $requester->is($actor)) {
            $requester->notify(new MembershipApproved($space, $actor));
        }

        return $request;
    }

    public function reject(User $actor, SpaceMember $request): void
    {
        $space = $this->spaceOf($request);
        Gate::forUser($actor)->authorize('manageMembers', $space);
        $this->assertStatus($request, SpaceMemberStatus::Pending);

        DB::transaction(fn () => $request->delete());

        $this->access->forget($space);
    }

    /**
     * Invites members of the space's institution who take part in the community and have no row in the space yet
     * (others are skipped). Returns the number of invitations sent.
     *
     * @param  iterable<User>  $invitees
     */
    public function invite(User $actor, Space $space, iterable $invitees): int
    {
        Gate::forUser($actor)->authorize('manageMembers', $space);

        $invited = [];

        foreach ($invitees as $invitee) {
            if (! $this->canBeAdded($invitee, $space) || $invitee->is($actor) || $this->access->membership($invitee, $space) !== null) {
                continue;
            }

            $this->rateLimits->hit('invitations', $actor);

            DB::transaction(fn () => SpaceMember::query()->create([
                'space_id' => $space->getKey(),
                'user_id' => $invitee->getKey(),
                'role' => SpaceRole::Member,
                'status' => SpaceMemberStatus::Invited,
                'invited_by' => $actor->getKey(),
            ]));

            $this->access->forget($space);
            $invited[] = $invitee;
        }

        Notification::send($invited, new SpaceInvitationReceived($space, $actor));

        return count($invited);
    }

    public function acceptInvitation(User $user, Space $space): SpaceMember
    {
        Gate::forUser($user)->authorize('respondToInvitation', $space);

        $membership = $this->access->membership($user, $space);
        assert($membership instanceof SpaceMember);

        DB::transaction(fn () => $membership->forceFill([
            'status' => SpaceMemberStatus::Active,
            'joined_at' => now(),
        ])->save());

        $this->access->forget($space);

        return $membership;
    }

    public function declineInvitation(User $user, Space $space): void
    {
        Gate::forUser($user)->authorize('respondToInvitation', $space);

        $membership = $this->access->membership($user, $space);

        DB::transaction(fn () => $membership?->delete());

        $this->access->forget($space);
    }

    /**
     * Promotes an active member to coordinator or back (owner or administrator). Never to or from owner: that is an
     * ownership transfer.
     */
    public function changeRole(User $actor, SpaceMember $member, SpaceRole $role): SpaceMember
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageModerators', $space);
        $this->assertStatus($member, SpaceMemberStatus::Active);

        if ($role === SpaceRole::Owner || $member->role === SpaceRole::Owner) {
            throw $this->refusal('owner_role');
        }

        if ($member->role === $role) {
            return $member;
        }

        DB::transaction(function () use ($actor, $space, $member, $role): void {
            $from = $member->role;
            $member->forceFill(['role' => $role])->save();

            $this->audit($actor, $space, 'role_changed', $member, ['from' => $from->value, 'to' => $role->value]);
        });

        $this->access->forget($space);

        return $member;
    }

    /**
     * Gives the space to another member of its institution (administrators only). The former owner stays as a
     * coordinator; the new owner becomes active, unmuted, without restriction.
     */
    public function transferOwnership(User $actor, Space $space, User $newOwner): void
    {
        Gate::forUser($actor)->authorize('update', $space);

        if (! $actor->checkPermissionTo('Update:Space')) {
            throw new AuthorizationException(__('spaces.errors.administrators_only'));
        }

        if (! $this->canBeAdded($newOwner, $space)) {
            throw $this->refusal('not_participant');
        }

        DB::transaction(function () use ($actor, $space, $newOwner): void {
            SpaceMember::query()
                ->where('space_id', $space->getKey())
                ->where('role', SpaceRole::Owner->value)
                ->where('user_id', '!=', $newOwner->getKey())
                ->update(['role' => SpaceRole::Moderator->value]);

            $membership = SpaceMember::query()->firstOrNew([
                'space_id' => $space->getKey(),
                'user_id' => $newOwner->getKey(),
            ]);

            $membership->forceFill([
                'role' => SpaceRole::Owner,
                'status' => SpaceMemberStatus::Active,
                'muted_until' => null,
                'joined_at' => $membership->joined_at ?? now(),
            ])->save();

            $this->audit($actor, $space, 'ownership_transferred', $membership);
        });

        $this->access->forget($space);
    }

    /**
     * Gives a club office to an active member (owner or administrator), or clears it. An office has one holder: the
     * previous holder loses it.
     */
    public function assignOffice(User $actor, SpaceMember $member, ?ClubOffice $office): SpaceMember
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageModerators', $space);

        if (! $space->isClub()) {
            throw $this->refusal('not_club');
        }

        $this->assertStatus($member, SpaceMemberStatus::Active);

        DB::transaction(function () use ($space, $member, $office): void {
            if ($office !== null) {
                SpaceMember::query()
                    ->where('space_id', $space->getKey())
                    ->where('club_office', $office->value)
                    ->whereKeyNot($member->getKey())
                    ->update(['club_office' => null]);
            }

            $member->forceFill(['club_office' => $office])->save();
        });

        $this->access->forget($space);

        return $member;
    }

    public function mute(User $actor, SpaceMember $member, MuteDuration $duration): SpaceMember
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageMembers', $space);
        $this->assertStatus($member, SpaceMemberStatus::Active);
        $this->assertCanActOn($actor, $space, $member);

        DB::transaction(function () use ($actor, $space, $member, $duration): void {
            $member->forceFill(['muted_until' => $duration->until()])->save();

            $this->audit($actor, $space, 'member_muted', $member, ['duration' => $duration->value]);
        });

        $this->access->forget($space);

        return $member;
    }

    public function unmute(User $actor, SpaceMember $member): SpaceMember
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageMembers', $space);

        DB::transaction(fn () => $member->forceFill(['muted_until' => null])->save());

        $this->access->forget($space);

        return $member;
    }

    /**
     * Bans a member of the space's institution: their row becomes `banned` (created if absent) and they can no
     * longer see the space (ADR P4-N).
     */
    public function ban(User $actor, Space $space, User $target): SpaceMember
    {
        Gate::forUser($actor)->authorize('manageMembers', $space);

        if ((int) $target->institution_id !== (int) $space->institution_id) {
            throw $this->refusal('not_participant');
        }

        $membership = SpaceMember::query()->firstOrNew([
            'space_id' => $space->getKey(),
            'user_id' => $target->getKey(),
        ]);

        if ($membership->exists) {
            $this->assertCanActOn($actor, $space, $membership);
        } elseif ($target->is($actor)) {
            throw $this->refusal('self');
        }

        if ($membership->isBanned()) {
            return $membership;
        }

        DB::transaction(function () use ($actor, $space, $membership): void {
            $membership->forceFill([
                'role' => SpaceRole::Member,
                'status' => SpaceMemberStatus::Banned,
                'club_office' => null,
                'muted_until' => null,
                'joined_at' => null,
            ])->save();

            $this->audit($actor, $space, 'member_banned', $membership);
        });

        $this->access->forget($space);

        return $membership;
    }

    public function unban(User $actor, SpaceMember $member): void
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageMembers', $space);
        $this->assertStatus($member, SpaceMemberStatus::Banned);

        DB::transaction(function () use ($actor, $space, $member): void {
            $this->audit($actor, $space, 'member_unbanned', $member);
            $member->delete();
        });

        $this->access->forget($space);
    }

    /**
     * Removes an active member or withdraws an invitation.
     */
    public function remove(User $actor, SpaceMember $member): void
    {
        $space = $this->spaceOf($member);
        Gate::forUser($actor)->authorize('manageMembers', $space);

        if (! in_array($member->status, [SpaceMemberStatus::Active, SpaceMemberStatus::Invited], true)) {
            throw $this->refusal('not_active');
        }

        $this->assertCanActOn($actor, $space, $member);

        DB::transaction(fn () => $member->delete());

        $this->access->forget($space);
    }

    /**
     * Adds a member directly (admin relation manager, coordinators). A coordinator role needs the owner or an
     * administrator; ownership goes through transferOwnership(). A pending request or an invitation becomes active.
     */
    public function addMember(User $actor, Space $space, User $user, SpaceRole $role = SpaceRole::Member): SpaceMember
    {
        Gate::forUser($actor)->authorize('manageMembers', $space);

        if ($role === SpaceRole::Owner) {
            throw $this->refusal('owner_role');
        }

        if ($role === SpaceRole::Moderator) {
            Gate::forUser($actor)->authorize('manageModerators', $space);
        }

        if (! $this->canBeAdded($user, $space)) {
            throw $this->refusal('not_participant');
        }

        $membership = SpaceMember::query()->firstOrNew([
            'space_id' => $space->getKey(),
            'user_id' => $user->getKey(),
        ]);

        if ($membership->exists && $membership->isActive()) {
            throw $this->refusal('already_member');
        }

        if ($membership->isBanned()) {
            throw $this->refusal('banned_member');
        }

        DB::transaction(fn () => $membership->forceFill([
            'role' => $role,
            'status' => SpaceMemberStatus::Active,
            'joined_at' => now(),
        ])->save());

        $this->access->forget($space);

        return $membership;
    }

    /**
     * The active owner and coordinators of the space.
     *
     * @return Collection<int, User>
     */
    private function moderatorsOf(Space $space): Collection
    {
        return User::withoutInstitutionScope()
            ->where('institution_id', $space->institution_id)
            ->whereIn('id', SpaceMember::query()
                ->active()
                ->where('space_id', $space->getKey())
                ->whereIn('role', [SpaceRole::Owner->value, SpaceRole::Moderator->value])
                ->select('user_id'))
            ->get();
    }

    /**
     * A participant of the space's institution.
     */
    private function canBeAdded(User $user, Space $space): bool
    {
        return (int) $user->institution_id === (int) $space->institution_id && $this->access->canParticipate($user);
    }

    private function spaceOf(SpaceMember $member): Space
    {
        $space = $member->space;

        abort_if($space === null, 404);

        return $space;
    }

    private function assertStatus(SpaceMember $member, SpaceMemberStatus $status): void
    {
        if ($member->status !== $status) {
            throw $this->refusal($status === SpaceMemberStatus::Pending ? 'not_pending' : 'not_active');
        }
    }

    /**
     * Nobody acts on themselves or on the owner; coordinators are protected from other coordinators.
     */
    private function assertCanActOn(User $actor, Space $space, SpaceMember $member): void
    {
        if ((int) $member->user_id === (int) $actor->getKey()) {
            throw $this->refusal('self');
        }

        if ($member->role === SpaceRole::Owner) {
            throw $this->refusal('protected_member');
        }

        if ($member->role === SpaceRole::Moderator && ! Gate::forUser($actor)->allows('manageModerators', $space)) {
            throw $this->refusal('protected_member');
        }
    }

    /**
     * An audit entry on the space (§10), naming the member by UUID.
     *
     * @param  array<string, string>  $properties
     */
    private function audit(User $actor, Space $space, string $event, SpaceMember $member, array $properties = []): void
    {
        $memberUuid = User::withoutInstitutionScope()->whereKey($member->user_id)->value('uuid');

        activity()
            ->performedOn($space)
            ->causedBy($actor)
            ->event($event)
            ->withProperties(['member_uuid' => $memberUuid, ...$properties])
            ->log($event);
    }

    private function refusal(string $key): CommunityException
    {
        $message = __('spaces.errors.'.$key);

        return new CommunityException(is_string($message) ? $message : $key);
    }

    private function string(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * @template TEnum of BackedEnum
     *
     * @param  class-string<TEnum>  $enum
     * @return TEnum|null
     */
    private function enum(string $enum, mixed $value): ?BackedEnum
    {
        if ($value instanceof $enum) {
            return $value;
        }

        return is_string($value) ? $enum::tryFrom($value) : null;
    }
}
