<?php

namespace App\Filament\Admin\Resources\Spaces\Support;

use App\Enums\Role;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * Members of one institution who take part in the community (active teachers and students, ADR P4-C), for the owner
 * select of the space form and the "add member" action of the members relation manager.
 *
 * Users are read without the institution scope but always filtered on the institution of the space (or of the form),
 * so a national administrator viewing one institution can still pick the owner of a space of another one, and an
 * institution administrator only ever gets their own institution (the form never trusts a hidden institution field).
 */
final class SpaceParticipants
{
    public const int RESULTS = 20;

    /**
     * Active teachers and students of the institution.
     *
     * @return Builder<User>
     */
    public static function query(?int $institutionId): Builder
    {
        return User::withoutInstitutionScope()
            ->where('institution_id', $institutionId ?? 0)
            ->active()
            ->role([Role::Teacher->value, Role::Student->value]);
    }

    /**
     * Search results keyed by user id; members already in `$except` (any status) are left out.
     *
     * @return array<int, string>
     */
    public static function search(?int $institutionId, string $search, ?Space $except = null): array
    {
        $term = '%'.addcslashes(trim($search), '%_\\').'%';

        return self::query($institutionId)
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', $term)
                ->orWhere('name_ar', 'like', $term)
                ->orWhere('email', 'like', $term))
            ->when($except !== null, fn (Builder $query): Builder => $query->whereNotIn(
                'id',
                SpaceMember::query()->where('space_id', $except?->getKey())->select('user_id'),
            ))
            ->orderBy('name')
            ->orderBy('id')
            ->limit(self::RESULTS)
            ->get()
            ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => self::label($user)])
            ->all();
    }

    public static function find(?int $institutionId, mixed $userId): ?User
    {
        if (! is_numeric($userId)) {
            return null;
        }

        $user = self::query($institutionId)->whereKey((int) $userId)->first();

        return $user !== null && app(CommunityAccess::class)->canParticipate($user) ? $user : null;
    }

    public static function labelOf(?int $institutionId, mixed $userId): ?string
    {
        $user = is_numeric($userId) ? self::query($institutionId)->whereKey((int) $userId)->first() : null;

        return $user !== null ? self::label($user) : null;
    }

    public static function label(User $user): string
    {
        return $user->display_name.' — '.$user->email;
    }

    /**
     * Validation rule of a participant select: the user must take part in the community of the institution.
     */
    public static function rule(Closure $institutionId): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($institutionId): void {
            if (blank($value)) {
                return;
            }

            if (self::find($institutionId(), $value) === null) {
                $fail(__('community-admin.validation.not_participant'));
            }
        };
    }

    /**
     * The id of the active owner of the space, or null (the owner deleted their account).
     */
    public static function ownerId(Space $space): ?int
    {
        $id = SpaceMember::query()
            ->where('space_id', $space->getKey())
            ->where('role', SpaceRole::Owner->value)
            ->where('status', SpaceMemberStatus::Active->value)
            ->value('user_id');

        return $id !== null ? (int) $id : null;
    }
}
