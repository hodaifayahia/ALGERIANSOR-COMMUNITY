<?php

namespace App\Support\Messaging;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\SpaceMemberStatus;
use App\Enums\VolunteerStatus;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Settings\MessagingSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Who may message whom (Phases 5-6 contract §5.2, ADR P56-D). Registered as a scoped singleton (CampusServiceProvider):
 * blocks and shared contexts are memoised per request/job; call forget() after writing a block.
 *
 * The rules apply to starting a conversation or adding someone to a group; replying in an existing conversation only
 * needs active participation and, in a 1:1 conversation, no block. canStartWith() and messageableUsersQuery() express
 * the same rules (a test compares both).
 */
final class MessagingAccess
{
    /**
     * Primary roles that use messaging (partners never do, ADR P56-H).
     *
     * @var list<Role>
     */
    public const array ROLES = [Role::Admin, Role::InstitutionAdmin, Role::Teacher, Role::Student];

    /**
     * Memoised blocks: "min:max" => blocked either way.
     *
     * @var array<string, bool>
     */
    private array $blocks = [];

    /**
     * Memoised shared contexts: "min:max" => bool.
     *
     * @var array<string, bool>
     */
    private array $contexts = [];

    public function canUseMessaging(User $user): bool
    {
        return $user->isActive()
            && in_array($user->primaryRole(), self::ROLES, true)
            && (bool) FeatureSettings::valueOrDefault('messaging');
    }

    public function canStartWith(User $from, User $to): bool
    {
        if ((int) $from->getKey() === (int) $to->getKey()
            || ! $this->canUseMessaging($from)
            || ! $this->canUseMessaging($to)
            || $this->isBlocked($from, $to)) {
            return false;
        }

        $fromRole = $from->primaryRole();
        $toRole = $to->primaryRole();

        if ($fromRole === Role::Admin && $from->institution_id === null) {
            return true;
        }

        if ($from->institution_id === null || $to->institution_id !== $from->institution_id) {
            return false;
        }

        return match ($fromRole) {
            Role::Admin, Role::InstitutionAdmin, Role::Teacher => true,
            Role::Student => match ($toRole) {
                Role::Admin, Role::InstitutionAdmin => true,
                Role::Teacher => $this->hasOpenInbox($to) || $this->sharesContext($from, $to),
                Role::Student => MessagingSettings::studentsCanMessageStudents() && $this->sharesContext($from, $to),
                default => false,
            },
            default => false,
        };
    }

    /**
     * Both active members of one space, both active registrants (or the organiser) of one event that is not cancelled,
     * or both active volunteers (or the supervisor) of one initiative.
     */
    public function sharesContext(User $first, User $second): bool
    {
        $key = $this->pairKey($first, $second);

        if (! array_key_exists($key, $this->contexts)) {
            $this->contexts[$key] = DB::query()
                ->fromSub($this->contextPeerIdsQuery((int) $first->getKey()), 'peers')
                ->where('peers.user_id', (int) $second->getKey())
                ->exists();
        }

        return $this->contexts[$key];
    }

    /**
     * Whether either member blocked the other (memoised).
     */
    public function isBlocked(User $first, User $second): bool
    {
        $key = $this->pairKey($first, $second);

        if (! array_key_exists($key, $this->blocks)) {
            $firstId = (int) $first->getKey();
            $secondId = (int) $second->getKey();

            $this->blocks[$key] = DB::table('user_blocks')
                ->where(fn (QueryBuilder $query) => $query->where('blocker_id', $firstId)->where('blocked_id', $secondId))
                ->orWhere(fn (QueryBuilder $query) => $query->where('blocker_id', $secondId)->where('blocked_id', $firstId))
                ->exists();
        }

        return $this->blocks[$key];
    }

    /**
     * Drops the memoised blocks and contexts. Call after writing a block.
     */
    public function forget(): void
    {
        $this->blocks = [];
        $this->contexts = [];
    }

    /**
     * The members the user may start a conversation with (same rules as canStartWith()), searched by name. Callers
     * limit it (20).
     *
     * @return Builder<User>
     */
    public function messageableUsersQuery(User $from, ?string $search = null): Builder
    {
        $query = User::query()->withoutGlobalScope(InstitutionScope::class);

        if (! $this->canUseMessaging($from)) {
            return $query->whereRaw('1 = 0');
        }

        $fromId = (int) $from->getKey();
        $roleValues = static fn (array $roles): array => array_map(static fn (Role $role): string => $role->value, $roles);

        $query->active()
            ->whereKeyNot($fromId)
            ->role($roleValues(self::ROLES))
            ->whereNotIn('users.id', DB::table('user_blocks')->select('blocked_id')->where('blocker_id', $fromId))
            ->whereNotIn('users.id', DB::table('user_blocks')->select('blocker_id')->where('blocked_id', $fromId));

        $fromRole = $from->primaryRole();

        if (! ($fromRole === Role::Admin && $from->institution_id === null)) {
            if ($from->institution_id === null) {
                return $query->whereRaw('1 = 0');
            }

            $query->where('users.institution_id', $from->institution_id);

            if ($fromRole === Role::Student) {
                $peers = $this->contextPeerIdsQuery($fromId);

                $query->where(function (Builder $query) use ($roleValues, $peers): void {
                    $query->role($roleValues([Role::Admin, Role::InstitutionAdmin]))
                        ->orWhere(function (Builder $query) use ($roleValues, $peers): void {
                            $query->role($roleValues([Role::Teacher]))
                                ->where(function (Builder $query) use ($peers): void {
                                    $query->whereIn('users.id', DB::table('user_profiles')->select('user_id')->where('open_inbox', true))
                                        ->orWhereIn('users.id', DB::query()->fromSub($peers, 'peers')->select('peers.user_id'));
                                });
                        });

                    if (MessagingSettings::studentsCanMessageStudents()) {
                        $query->orWhere(function (Builder $query) use ($roleValues, $peers): void {
                            $query->role($roleValues([Role::Student]))
                                ->whereIn('users.id', DB::query()->fromSub($peers, 'peers')->select('peers.user_id'));
                        });
                    }
                });
            }
        }

        $search = trim((string) $search);

        if ($search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

            $query->where(fn (Builder $query) => $query->where('users.name', 'like', $like)->orWhere('users.name_ar', 'like', $like));
        }

        return $query->orderBy('users.name');
    }

    private function hasOpenInbox(User $user): bool
    {
        $user->loadMissing('profile');

        return (bool) $user->profile?->open_inbox;
    }

    /**
     * Ids (column `user_id`) of the members sharing a space, an event or an initiative with the user (the user included).
     */
    private function contextPeerIdsQuery(int $userId): QueryBuilder
    {
        $active = SpaceMemberStatus::Active->value;

        $spaces = DB::table('space_members as peer')
            ->select('peer.user_id')
            ->join('spaces', 'spaces.id', '=', 'peer.space_id')
            ->whereNull('spaces.deleted_at')
            ->where('peer.status', $active)
            ->whereIn('peer.space_id', DB::table('space_members')->select('space_id')->where('user_id', $userId)->where('status', $active));

        $eventIds = DB::table('events')
            ->select('events.id')
            ->whereNull('events.deleted_at')
            ->where('events.status', '!=', EventStatus::Cancelled->value)
            ->where(function (QueryBuilder $query) use ($userId): void {
                $query->where('events.organizer_id', $userId)
                    ->orWhereIn('events.id', $this->activeRegistrations()->select('event_id')->where('user_id', $userId));
            });

        $registrants = $this->activeRegistrations()->select('user_id')->whereIn('event_id', $eventIds);
        $organisers = DB::table('events')->select('organizer_id as user_id')->whereNotNull('organizer_id')->whereIn('id', $eventIds);

        $initiativeIds = DB::table('initiatives')
            ->select('initiatives.id')
            ->whereNull('initiatives.deleted_at')
            ->where(function (QueryBuilder $query) use ($userId): void {
                $query->where('initiatives.supervisor_id', $userId)
                    ->orWhereIn('initiatives.id', $this->activeVolunteers()->select('initiative_id')->where('user_id', $userId));
            });

        $volunteers = $this->activeVolunteers()->select('user_id')->whereIn('initiative_id', $initiativeIds);
        $supervisors = DB::table('initiatives')->select('supervisor_id as user_id')->whereNotNull('supervisor_id')->whereIn('id', $initiativeIds);

        return $spaces->union($registrants)->union($organisers)->union($volunteers)->union($supervisors);
    }

    private function activeRegistrations(): QueryBuilder
    {
        return DB::table('event_registrations')
            ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value]);
    }

    private function activeVolunteers(): QueryBuilder
    {
        return DB::table('initiative_volunteers')->where('status', VolunteerStatus::Active->value);
    }

    private function pairKey(User $first, User $second): string
    {
        $ids = [(int) $first->getKey(), (int) $second->getKey()];
        sort($ids);

        return $ids[0].':'.$ids[1];
    }
}
