<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\TalentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A student's talent profile (Phase 8 contract §4, ADR P8-B): headline, bio, categories, skills, links, private
 * portfolio files, "open to opportunities" and a visibility level. Institution-scoped (the owner's institution);
 * `visibleTo()` is the only directory query.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $user_id
 * @property string|null $headline
 * @property string|null $bio
 * @property list<string> $categories TalentCategory values
 * @property list<string> $skills
 * @property list<array{label: string, url: string}> $links
 * @property bool $is_open_to_opportunities
 * @property TalentVisibility $visibility
 * @property Carbon|null $public_consent_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $user
 * @property-read User|null $hider
 */
#[Fillable([
    'institution_id',
    'user_id',
    'headline',
    'bio',
    'categories',
    'skills',
    'links',
    'is_open_to_opportunities',
    'visibility',
    'public_consent_at',
    'hidden_at',
    'hidden_by',
])]
class TalentProfile extends Model implements HasMedia
{
    /** @use HasFactory<TalentProfileFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, SoftDeletes;

    public const string PORTFOLIO_COLLECTION = 'portfolio';

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'categories' => '[]',
        'skills' => '[]',
        'links' => '[]',
        'is_open_to_opportunities' => false,
        'visibility' => 'institution',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'user_id' => 'integer',
            'categories' => 'array',
            'skills' => 'array',
            'links' => 'array',
            'is_open_to_opportunities' => 'boolean',
            'visibility' => TalentVisibility::class,
            'public_consent_at' => 'datetime',
            'hidden_at' => 'datetime',
            'hidden_by' => 'integer',
        ];
    }

    /**
     * The owner. Unscoped: partners (closed mode) read profiles of every institution they may see.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * The categories as enum cases (unknown values dropped).
     *
     * @return list<TalentCategory>
     */
    public function categoryCases(): array
    {
        return array_values(array_filter(array_map(
            fn (mixed $value): ?TalentCategory => is_string($value) ? TalentCategory::tryFrom($value) : null,
            $this->categories ?? [],
        )));
    }

    /**
     * Profiles that may appear in a directory: not hidden, with a headline, of an active member.
     *
     * @param  Builder<TalentProfile>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('hidden_at'))
            ->whereNotNull($query->qualifyColumn('headline'))
            ->where($query->qualifyColumn('headline'), '!=', '')
            ->whereHas('user', fn (Builder $user): Builder => $user->where('status', AccountStatus::Active->value));
    }

    /**
     * The directory query of a viewer (ADR P8-B): listed profiles the viewer may see, plus the viewer's own profile.
     * Hidden profiles stay visible to holders of `Update:TalentProfile` (their institution, or every one when
     * national). Partners read across institutions (closed mode), so the institution scope is lifted for them only.
     *
     * @param  Builder<TalentProfile>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $viewer): void
    {
        $profiles = $query->getModel();
        $canModerate = $viewer->isActive() && $viewer->checkPermissionTo('Update:TalentProfile');

        if ($viewer->isPartner()) {
            $query->withoutGlobalScope(InstitutionScope::class);
        }

        $query->where(function (Builder $visible) use ($viewer, $canModerate, $profiles): void {
            $visible->where($profiles->qualifyColumn('user_id'), $viewer->getKey());

            if (! $viewer->isActive()) {
                return;
            }

            $visible->orWhere(function (Builder $others) use ($viewer, $canModerate, $profiles): void {
                $others->where($profiles->qualifyColumn('headline'), '!=', '')
                    ->whereNotNull($profiles->qualifyColumn('headline'))
                    ->whereHas('user', fn (Builder $user): Builder => $user->where('status', AccountStatus::Active->value));

                if (! $canModerate) {
                    $others->whereNull($profiles->qualifyColumn('hidden_at'));
                }

                if ($viewer->isPartner()) {
                    $others->whereIn($profiles->qualifyColumn('visibility'), TalentVisibility::atLeast(TalentVisibility::Partners));

                    return;
                }

                $others->whereIn($profiles->qualifyColumn('visibility'), TalentVisibility::atLeast(TalentVisibility::Institution));

                if (! $viewer->canAccessAllInstitutions()) {
                    $viewer->institution_id === null
                        ? $others->whereRaw('1 = 0')
                        : $others->where($profiles->qualifyColumn('institution_id'), $viewer->institution_id);
                }
            });
        });
    }

    /**
     * Profiles of the public `/talents` page: listed, public with consent, every institution.
     *
     * @param  Builder<TalentProfile>  $query
     */
    #[Scope]
    protected function publicListing(Builder $query): void
    {
        $query->withoutGlobalScope(InstitutionScope::class)
            ->listed()
            ->where($query->qualifyColumn('visibility'), TalentVisibility::Public->value)
            ->whereNotNull($query->qualifyColumn('public_consent_at'));
    }

    /**
     * Single-record form of visibleTo() (policies).
     */
    public function isVisibleTo(User $viewer): bool
    {
        if ($this->user_id === $viewer->getKey()) {
            return true;
        }

        if (! $viewer->isActive() || blank($this->headline) || $this->loadMissing('user')->user?->status !== AccountStatus::Active) {
            return false;
        }

        $canModerate = $viewer->checkPermissionTo('Update:TalentProfile');

        if ($this->hidden_at !== null && ! $canModerate) {
            return false;
        }

        if ($viewer->isPartner()) {
            return $this->visibility->visibleToPartners();
        }

        if ($this->visibility->rank() < TalentVisibility::Institution->rank()) {
            return false;
        }

        return $viewer->canAccessAllInstitutions()
            || ($viewer->institution_id !== null && $viewer->institution_id === $this->institution_id);
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Shown on the public page: public with consent and not hidden.
     */
    public function isPublic(): bool
    {
        return $this->visibility === TalentVisibility::Public
            && $this->public_consent_at !== null
            && $this->hidden_at === null;
    }

    /**
     * Portfolio files stay on the private disk, served by TalentFileController.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::PORTFOLIO_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
    }
}
