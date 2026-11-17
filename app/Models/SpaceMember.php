<?php

namespace App\Models;

use App\Enums\ClubOffice;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\SpaceMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's row in a space (Phase 4 contract §4): space role, status (pending request, invitation, active, banned),
 * optional club office (a title, ADR P4-K) and mute. No institution of its own: reached through its scoped space.
 *
 * @property int $id
 * @property int $space_id
 * @property int $user_id
 * @property SpaceRole $role
 * @property SpaceMemberStatus $status
 * @property ClubOffice|null $club_office
 * @property int|null $invited_by
 * @property Carbon|null $muted_until
 * @property Carbon|null $joined_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Space|null $space
 * @property-read User|null $user
 * @property-read User|null $inviter
 */
#[Fillable(['space_id', 'user_id', 'role', 'status', 'club_office', 'invited_by', 'muted_until', 'joined_at'])]
class SpaceMember extends Model
{
    /** @use HasFactory<SpaceMemberFactory> */
    use HasFactory;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'member',
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'space_id' => 'integer',
            'user_id' => 'integer',
            'role' => SpaceRole::class,
            'status' => SpaceMemberStatus::class,
            'club_office' => ClubOffice::class,
            'invited_by' => 'integer',
            'muted_until' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Who sent the invitation, whatever their institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<SpaceMember>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), SpaceMemberStatus::Active->value);
    }

    /**
     * @param  Builder<SpaceMember>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), SpaceMemberStatus::Pending->value);
    }

    /**
     * @param  Builder<SpaceMember>  $query
     */
    #[Scope]
    protected function invited(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), SpaceMemberStatus::Invited->value);
    }

    /**
     * @param  Builder<SpaceMember>  $query
     */
    #[Scope]
    protected function banned(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), SpaceMemberStatus::Banned->value);
    }

    public function isActive(): bool
    {
        return $this->status === SpaceMemberStatus::Active;
    }

    /**
     * Active owner or moderator.
     */
    public function isModerator(): bool
    {
        return $this->isActive() && $this->role->canModerate();
    }

    public function isOwner(): bool
    {
        return $this->isActive() && $this->role === SpaceRole::Owner;
    }

    public function isMuted(): bool
    {
        return $this->muted_until !== null && $this->muted_until->isFuture();
    }

    public function isBanned(): bool
    {
        return $this->status === SpaceMemberStatus::Banned;
    }
}
