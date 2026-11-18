<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\OrganizationMemberRole;
use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsTranslatableActivity;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A partner organisation (ADR-044). Partners are national (D11): organisations are not institution-scoped and are
 * reviewed by national administrators. Created by the approval of a partner application; shown on the public site
 * only when an administrator sets `is_public` (and it is active).
 *
 * @property int $id
 * @property string $uuid
 * @property string $slug
 * @property string $name
 * @property string|null $short_name
 * @property string|null $description
 * @property OrganizationType $type
 * @property PartnerTier|null $tier
 * @property string|null $website
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $city
 * @property array<string, string>|null $social_links
 * @property bool $is_active
 * @property bool $is_public
 * @property int $sort_order
 * @property Carbon|null $partnership_started_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'name',
    'short_name',
    'description',
    'type',
    'tier',
    'website',
    'email',
    'phone',
    'city',
    'social_links',
    'is_active',
    'is_public',
    'sort_order',
    'partnership_started_at',
])]
class Organization extends Model implements HasMedia
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasPublicUuid, HasSlug, HasTranslations, InteractsWithMedia, LogsTranslatableActivity, SoftDeletes {
        HasSlug::resolveRouteBindingQuery insteadof HasPublicUuid;
        HasPublicUuid::resolveRouteBindingQuery as protected resolveUuidRouteBindingQuery;
    }

    public const string LOGO_COLLECTION = 'logo';

    /**
     * Networks accepted in `social_links` (values are https URLs).
     *
     * @var list<string>
     */
    public const array SOCIAL_NETWORKS = ['facebook', 'instagram', 'linkedin', 'x', 'youtube', 'tiktok'];

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'short_name', 'description'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'is_public' => false,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'tier' => PartnerTier::class,
            'social_links' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
            'partnership_started_at' => 'date',
        ];
    }

    /**
     * Partner users of the organisation. Unscoped (D19): partner users have no institution.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps()
            ->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function owners(): BelongsToMany
    {
        return $this->members()->wherePivot('role', OrganizationMemberRole::Owner->value);
    }

    /**
     * The approved application that created the organisation.
     *
     * @return HasOne<PartnerApplication, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(PartnerApplication::class);
    }

    /**
     * @param  Builder<Organization>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * Active organisations an administrator chose to show on the public site.
     *
     * @param  Builder<Organization>  $query
     */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->where($query->qualifyColumn('is_public'), true);
    }

    /**
     * @param  Builder<Organization>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }

    /**
     * Whether the user is a member of the organisation. Read through the user's organisations: Organization is not
     * institution-scoped, so this also works for a closed-mode partner.
     */
    public function hasMember(User $user): bool
    {
        return $user->organizations()->whereKey($this->getKey())->exists();
    }

    /**
     * The re-encoded logo conversion, or null until a logo exists.
     */
    public function logoUrl(string $conversion = 'thumb'): ?string
    {
        $logo = $this->getFirstMedia(self::LOGO_COLLECTION);

        if ($logo === null || ! $logo->hasGeneratedConversion($conversion)) {
            return null;
        }

        return $logo->getUrl($conversion);
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (Organization $organization): string => $organization->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate();
    }

    protected function slugSource(): string
    {
        foreach ([Locale::Fr, Locale::En, Locale::Ar] as $locale) {
            $name = $this->getTranslation('name', $locale->value, false);

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return 'organization';
    }

    /**
     * Keep UUID validation on route binding while HasSlug owns `resolveRouteBindingQuery`.
     *
     * @param  Model|Relation<*, *, *>|Builder<*>  $query
     * @return Builder<*>|Relation<*, *, *>
     */
    protected function resolveModelRouteBindingQuery($query, mixed $value, ?string $field = null): Builder|Relation
    {
        return $this->resolveUuidRouteBindingQuery($query, $value, $field);
    }

    /**
     * Same rules as the institution logo: private original, public WebP conversions, no SVG.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::LOGO_COLLECTION)
            ->singleFile()
            ->useDisk('local')
            ->storeConversionsOnDisk('public')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->performOnCollections(self::LOGO_COLLECTION)
            ->nonQueued()
            ->fit(Fit::Contain, 160, 160)
            ->format('webp');

        $this->addMediaConversion('card')
            ->performOnCollections(self::LOGO_COLLECTION)
            ->nonQueued()
            ->fit(Fit::Contain, 480, 480)
            ->format('webp');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name', 'short_name', 'description', 'type', 'tier', 'website', 'email', 'phone', 'city',
                'social_links', 'is_active', 'is_public', 'sort_order', 'partnership_started_at',
            ])
            ->useAttributeRawValues(['name', 'short_name', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
