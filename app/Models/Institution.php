<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\MemberType;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsTranslatableActivity;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\InstitutionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A university (ADR-041). The University of Ghardaïa is the primary institution (code UGHARDAIA), inserted by the
 * migration that creates the table. Faculties, departments, members, profiles, local causes and activity entries
 * belong to an institution; national administrators and partners belong to none.
 *
 * Its own global scope (column `id`) shows an institution administrator only their own row and a closed-mode user
 * none. Lists that must show every institution (switcher, overview widget, registration, uniqueness rules) query
 * `Institution::withoutGlobalScopes()` deliberately.
 *
 * Registration rules live here (ADR-043): e-mail domains (unique across institutions), domain restriction,
 * open/closed registrations and the approval switches.
 *
 * The `logo` media collection stays empty until the owner provides a logo: every UI falls back to the name.
 *
 * @property int $id
 * @property string $uuid
 * @property string $code
 * @property string $slug
 * @property string $name
 * @property string|null $short_name
 * @property string|null $city
 * @property string|null $website
 * @property list<string>|null $email_domains
 * @property bool $restrict_email_domains
 * @property bool $registration_open
 * @property bool $teachers_require_approval
 * @property bool $staff_require_approval
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $users_count
 * @property-read int|null $faculties_count
 */
#[Fillable([
    'code',
    'slug',
    'name',
    'short_name',
    'city',
    'website',
    'email_domains',
    'restrict_email_domains',
    'registration_open',
    'teachers_require_approval',
    'staff_require_approval',
    'is_active',
    'sort_order',
])]
class Institution extends Model implements HasMedia
{
    /** @use HasFactory<InstitutionFactory> */
    use HasFactory, HasPublicUuid, HasSlug, HasTranslations, InteractsWithMedia, LogsTranslatableActivity {
        HasSlug::resolveRouteBindingQuery insteadof HasPublicUuid;
        HasPublicUuid::resolveRouteBindingQuery as protected resolveUuidRouteBindingQuery;
    }

    public const string PRIMARY_CODE = 'UGHARDAIA';

    public const string LOGO_COLLECTION = 'logo';

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'short_name', 'city'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'restrict_email_domains' => false,
        'registration_open' => true,
        'teachers_require_approval' => true,
        'staff_require_approval' => false,
        'is_active' => true,
        'sort_order' => 0,
    ];

    private static ?int $primaryId = null;

    protected static function booted(): void
    {
        static::addGlobalScope(new InstitutionScope(column: 'id'));

        static::saved(function (): void {
            self::flushPrimaryCache();
        });

        static::deleted(function (): void {
            self::flushPrimaryCache();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_domains' => 'array',
            'restrict_email_domains' => 'boolean',
            'registration_open' => 'boolean',
            'teachers_require_approval' => 'boolean',
            'staff_require_approval' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The primary institution (the University of Ghardaïa), looked up without scopes.
     */
    public static function primary(): self
    {
        return self::withoutGlobalScopes()->where('code', self::PRIMARY_CODE)->firstOrFail();
    }

    /**
     * The primary institution's id, memoised (flushed when an institution is saved or deleted, and by the test case).
     */
    public static function primaryId(): int
    {
        return self::$primaryId ??= (int) self::withoutGlobalScopes()->where('code', self::PRIMARY_CODE)->valueOrFail('id');
    }

    public static function flushPrimaryCache(): void
    {
        self::$primaryId = null;
    }

    /**
     * The institution that owns an e-mail domain (case-insensitive, unscoped), or null.
     */
    public static function ownerOfDomain(string $domain): ?self
    {
        $domain = Str::lower(trim($domain));

        if ($domain === '') {
            return null;
        }

        return self::withoutGlobalScopes()
            ->whereNotNull('email_domains')
            ->get()
            ->first(fn (self $institution): bool => in_array($domain, $institution->normalizedEmailDomains(), true));
    }

    /**
     * @return HasMany<Faculty, $this>
     */
    public function faculties(): HasMany
    {
        return $this->hasMany(Faculty::class);
    }

    /**
     * @return HasMany<Department, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<UserProfile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(UserProfile::class);
    }

    /**
     * @param  Builder<Institution>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * @param  Builder<Institution>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy($query->qualifyColumn('sort_order'))->orderBy($query->qualifyColumn('id'));
    }

    /**
     * Active institutions whose registrations are open.
     *
     * @param  Builder<Institution>  $query
     */
    #[Scope]
    protected function acceptingRegistrations(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->where($query->qualifyColumn('registration_open'), true);
    }

    public function isPrimary(): bool
    {
        return $this->code === self::PRIMARY_CODE;
    }

    /**
     * Lower-cased e-mail domains without `@`.
     *
     * @return list<string>
     */
    public function normalizedEmailDomains(): array
    {
        $domains = [];

        foreach ((array) $this->email_domains as $domain) {
            $domain = Str::lower(ltrim(trim((string) $domain), '@'));

            if ($domain !== '') {
                $domains[] = $domain;
            }
        }

        return array_values(array_unique($domains));
    }

    /**
     * Whether an e-mail address may register with this institution: always when the restriction is off; otherwise
     * its domain must be one of the institution's domains exactly (sub-domains are refused).
     */
    public function allowsEmail(string $email): bool
    {
        if (! $this->restrict_email_domains) {
            return true;
        }

        $domain = Str::lower(Str::afterLast(trim($email), '@'));

        if ($domain === '' || ! str_contains(trim($email), '@')) {
            return false;
        }

        return in_array($domain, $this->normalizedEmailDomains(), true);
    }

    public function acceptsRegistrations(): bool
    {
        return $this->is_active && $this->registration_open;
    }

    public function requiresApprovalFor(MemberType $type): bool
    {
        return match ($type) {
            MemberType::Teacher => $this->teachers_require_approval,
            MemberType::Staff => $this->staff_require_approval,
            MemberType::Student, MemberType::Alumni => false,
        };
    }

    /**
     * Whether faculties, members or local causes still belong to the institution (it cannot be deleted then).
     * Unscoped on purpose: the answer must not depend on the viewer's institution view. Local causes count because
     * `causes.institution_id` restricts deletes; nulling it instead would silently turn them into shared causes.
     * Departments and profiles need no check: they follow faculties and users.
     *
     * A positive `faculties_count` / `users_count` (loaded unscoped by `InstitutionResource::withDependentCounts()`)
     * answers without a query; a zero count still runs the checks, as it covers neither trashed members nor causes.
     */
    public function hasDependents(): bool
    {
        if (($this->faculties_count ?? 0) > 0 || ($this->users_count ?? 0) > 0) {
            return true;
        }

        return Faculty::withoutInstitutionScope()->where('institution_id', $this->getKey())->exists()
            || User::withoutInstitutionScope()->withTrashed()->where('institution_id', $this->getKey())->exists()
            || Cause::withoutInstitutionScope()->where('institution_id', $this->getKey())->exists();
    }

    /**
     * The re-encoded logo conversion, or null until a logo exists (UIs then show the name).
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
            ->generateSlugsFrom(fn (Institution $institution): string => $institution->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
            ->doNotGenerateSlugsOnUpdate();
    }

    protected function slugSource(): string
    {
        $frenchName = $this->getTranslation('name', Locale::Fr->value, false);

        return is_string($frenchName) && $frenchName !== '' ? $frenchName : (string) $this->code;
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
     * The original stays on the private `local` disk (it may carry EXIF metadata); only the re-encoded WebP
     * conversions are published on the `public` disk. No SVG (script risk).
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
                'code', 'slug', 'name', 'short_name', 'city', 'website', 'email_domains', 'restrict_email_domains',
                'registration_open', 'teachers_require_approval', 'staff_require_approval', 'is_active', 'sort_order',
            ])
            ->useAttributeRawValues(['name', 'short_name', 'city'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
