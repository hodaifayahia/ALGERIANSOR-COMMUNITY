<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\HasPublicUuid;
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
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * A department inside a faculty. `name` is translatable (ar|fr|en), falling back to Arabic.
 * The slug is generated once from the French name and then stays stable.
 *
 * @property int $id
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
#[Fillable(['faculty_id', 'code', 'slug', 'name', 'sort_order', 'is_active'])]
class Department extends Model
{
    /** @use HasFactory<DepartmentFactory> */
    use HasFactory, HasPublicUuid, HasSlug, HasTranslations, LogsActivity {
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
     * Uses `profiles_count` when loaded with `withCount('profiles')`.
     */
    public function hasMembers(): bool
    {
        return $this->profiles_count !== null
            ? $this->profiles_count > 0
            : $this->profiles()->exists();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (Department $department): string => $department->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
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
            ->logOnly(['faculty_id', 'code', 'name', 'sort_order', 'is_active'])
            ->useAttributeRawValues(['name'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
