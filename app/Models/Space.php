<?php

namespace App\Models;

use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\CommunityAccess;
use Database\Factories\SpaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A community space of one institution (Phase 4 contract §4, ADR P4-B): an ordinary space or a club (ADR P4-K).
 * Access is open, on request or by invitation only; members, their space role and status live in `space_members`.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property SpaceKind $kind
 * @property SpaceAccess $access
 * @property string $name
 * @property string|null $description
 * @property string|null $rules
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, SpaceMember> $memberships
 * @property-read Collection<int, SpaceMember> $activeMemberships
 * @property-read Collection<int, User> $members
 * @property-read Collection<int, Post> $posts
 * @property-read User|null $creator
 */
#[Fillable(['institution_id', 'kind', 'access', 'name', 'description', 'rules', 'created_by'])]
class Space extends Model implements HasMedia
{
    /** @use HasFactory<SpaceFactory> */
    use BelongsToInstitution, HasFactory, HasPublicImageConversions, HasPublicUuid, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const string COVER_COLLECTION = 'cover';

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kind' => 'community',
        'access' => 'open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'kind' => SpaceKind::class,
            'access' => SpaceAccess::class,
            'created_by' => 'integer',
        ];
    }

    /**
     * Every membership row (pending requests, invitations and bans included).
     *
     * @return HasMany<SpaceMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(SpaceMember::class);
    }

    /**
     * @return HasMany<SpaceMember, $this>
     */
    public function activeMemberships(): HasMany
    {
        return $this->hasMany(SpaceMember::class)->where('status', SpaceMemberStatus::Active->value);
    }

    /**
     * Users with a membership row, whatever its status (filter on the pivot status).
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'space_members')
            ->withPivot(['role', 'status', 'club_office', 'muted_until', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * Who created the space, whatever their institution or deletion (audit need, not a leak).
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        /** @var BelongsTo<User, $this> $relation */
        $relation = $this->belongsTo(User::class, 'created_by')->withoutGlobalScope(InstitutionScope::class);

        return $relation->withTrashed();
    }

    /**
     * @param  Builder<Space>  $query
     */
    #[Scope]
    protected function communities(Builder $query): void
    {
        $query->where($query->qualifyColumn('kind'), SpaceKind::Community->value);
    }

    /**
     * @param  Builder<Space>  $query
     */
    #[Scope]
    protected function clubs(Builder $query): void
    {
        $query->where($query->qualifyColumn('kind'), SpaceKind::Club->value);
    }

    /**
     * @param  Builder<Space>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('name'))->orderBy($query->qualifyColumn('id'));
    }

    /**
     * Spaces the member may see (SpacePolicy::view for participants): open and request spaces they are not banned
     * from, plus invite-only spaces where they are active or invited. Empty for non-participants.
     *
     * @param  Builder<Space>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereIn($query->qualifyColumn('id'), app(CommunityAccess::class)->visibleSpaceIdsQuery($user));
    }

    public function isClub(): bool
    {
        return $this->kind === SpaceKind::Club;
    }

    /**
     * The re-encoded cover (public conversion), or null until one exists. Never the private original.
     */
    public function coverUrl(string $conversion = 'thumb'): ?string
    {
        $cover = $this->getFirstMedia(self::COVER_COLLECTION);

        if ($cover === null || ! $cover->hasGeneratedConversion($conversion)) {
            return null;
        }

        return $cover->getUrl($conversion);
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::COVER_COLLECTION);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::COVER_COLLECTION], queued: false);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['kind', 'access', 'name', 'description', 'rules', 'institution_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
