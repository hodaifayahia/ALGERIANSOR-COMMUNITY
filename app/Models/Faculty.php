<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsTranslatableActivity;
use Database\Factories\FacultyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
 * A faculty of an institution (codes and slugs are unique per institution). `name`, `short_name` and `description` are translatable (ar|fr|en),
 * falling back to Arabic. The slug is generated once from the French name (or the code) and then stays stable.
 *
 * @property int $id
 * @property int $institution_id
 * @property string $uuid
 * @property string $code
 * @property string $slug
 * @property string $name
 * @property string|null $short_name
 * @property string|null $description
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $departments_count
 * @property-read int|null $profiles_count
 */
#[Fillable(['institution_id', 'code', 'slug', 'name', 'short_name', 'description', 'sort_order', 'is_active'])]
class Faculty extends Model
{
    /** @use HasFactory<FacultyFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, HasSlug, HasTranslations, LogsTranslatableActivity {
        HasSlug::resolveRouteBindingQuery insteadof HasPublicUuid;
        HasPublicUuid::resolveRouteBindingQuery as protected resolveUuidRouteBindingQuery;
    }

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
        'sort_order' => 0,
        'is_active' => true,
    ];

    /**
     * A faculty with departments or members cannot change institution (its dependents would be split across two
     * institutions). Counted without the institution scope: the answer must not depend on the viewer.
     */
    protected static function booted(): void
    {
        static::updating(function (Faculty $faculty): void {
            if (! $faculty->isDirty('institution_id')) {
                return;
            }

            $hasDependents = Department::withoutInstitutionScope()->where('faculty_id', $faculty->getKey())->exists()
                || UserProfile::withoutInstitutionScope()->where('faculty_id', $faculty->getKey())->exists();

            if ($hasDependents) {
                throw ValidationException::withMessages([
                    'institution_id' => __('asr.access.institution_locked'),
                ]);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Department, $this>
     */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /**
     * @return HasMany<UserProfile, $this>
     */
    public function profiles(): HasMany
    {
        return $this->hasMany(UserProfile::class);
    }

    /**
     * Users whose profile belongs to this faculty.
     *
     * @return HasManyThrough<User, UserProfile, $this>
     */
    public function members(): HasManyThrough
    {
        return $this->hasManyThrough(User::class, UserProfile::class, 'faculty_id', 'id', 'id', 'user_id');
    }

    /**
     * @param  Builder<Faculty>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Faculty>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Whether the faculty still has departments or members (it cannot be deleted then).
     * Uses `departments_count` / `profiles_count` when loaded with `withCount()`.
     */
    public function hasDependents(): bool
    {
        $hasDepartments = $this->departments_count !== null
            ? $this->departments_count > 0
            : $this->departments()->exists();

        if ($hasDepartments) {
            return true;
        }

        return $this->profiles_count !== null
            ? $this->profiles_count > 0
            : $this->profiles()->exists();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (Faculty $faculty): string => $faculty->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
            ->doNotGenerateSlugsOnUpdate()
            ->extraScope(fn (Builder $query) => $query->where('institution_id', $this->institution_id));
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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['institution_id', 'code', 'name', 'short_name', 'description', 'sort_order', 'is_active'])
            ->useAttributeRawValues(['name', 'short_name', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
