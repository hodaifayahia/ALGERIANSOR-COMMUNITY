<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsTranslatableActivity;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A department inside a faculty. `name` is translatable (ar|fr|en), falling back to Arabic.
 * The slug is generated once from the French name and then stays stable.
 *
 * @property int $id
 * @property int $institution_id Copy of the faculty's institution
 * @property string $uuid
 * @property int $faculty_id
 * @property string|null $code
 * @property string $slug
 * @property string $name
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Faculty $faculty
 * @property-read int|null $profiles_count
 */
#[Fillable(['institution_id', 'faculty_id', 'code', 'slug', 'name', 'sort_order', 'is_active'])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, HasSlug, HasTranslations, LogsTranslatableActivity {
        HasSlug::resolveRouteBindingQuery insteadof HasPublicUuid;
        HasPublicUuid::resolveRouteBindingQuery as protected resolveUuidRouteBindingQuery;
    }

    /**
     * @var list<string>
     */
    public array $translatable = ['name'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
    ];

    /**
     * `institution_id` is a denormalised copy of the faculty's (contract D7), so composite unique indexes and the
     * institution scope work without joins. Looked up without the scope: the copy must not depend on the viewer.
     */
    protected static function booted(): void
    {
        static::saving(function (Department $department): void {
            if ($department->faculty_id === null) {
                return;
            }

            $institutionId = Faculty::withoutInstitutionScope()->whereKey($department->faculty_id)->value('institution_id');

            if ($institutionId !== null) {
                $department->institution_id = (int) $institutionId;
            }
        });

        static::updating(function (Department $department): void {
            $department->guardAgainstMove();
        });
    }

    /**
     * Backstop of the admin form for every code path: a department never changes institution (its slug is only
     * unique per institution and its members would be split), and a department with members keeps its faculty.
     *
     * @throws ValidationException
     */
    protected function guardAgainstMove(): void
    {
        if ($this->isDirty('institution_id') && $this->getOriginal('institution_id') !== null) {
            throw ValidationException::withMessages([
                'faculty_id' => __('asr.access.department_institution_locked'),
            ]);
        }

        if ($this->isDirty('faculty_id') && $this->membersExistUnscoped()) {
            throw ValidationException::withMessages([
                'faculty_id' => __('asr.access.department_faculty_locked'),
            ]);
        }
    }

    /**
     * Counted without the institution scope: the answer must not depend on the viewer's institution view.
     */
    protected function membersExistUnscoped(): bool
    {
        return UserProfile::withoutInstitutionScope()->where('department_id', $this->getKey())->exists();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'faculty_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * @return HasMany<UserProfile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(UserProfile::class);
    }

    /**
     * Users whose profile belongs to this department.
     *
     * @return HasManyThrough<User, UserProfile, $this>
     */
    public function members(): HasManyThrough
    {
        return $this->hasManyThrough(User::class, UserProfile::class, 'department_id', 'id', 'id', 'user_id');
    }

    /**
     * @param  Builder<Department>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Department>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Whether members still belong to the department (it cannot be deleted then).
     * Uses `profiles_count` when loaded with `withCount('profiles')` and positive; otherwise counts without the
     * institution scope, so the answer never depends on the viewer's institution view.
     */
    public function hasMembers(): bool
    {
        if ($this->profiles_count !== null && $this->profiles_count > 0) {
            return true;
        }

        return $this->membersExistUnscoped();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (Department $department): string => $department->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
            ->doNotGenerateSlugsOnUpdate()
            ->extraScope(fn (Builder $query) => $query->where('institution_id', $this->institution_id));
    }

    protected function slugSource(): string
    {
        foreach ([Locale::Fr, Locale::En, Locale::Ar] as $locale) {
            $name = $this->getTranslation('name', $locale->value, false);

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return (string) ($this->code ?? 'department');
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['institution_id', 'faculty_id', 'code', 'name', 'sort_order', 'is_active'])
            ->useAttributeRawValues(['name'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
