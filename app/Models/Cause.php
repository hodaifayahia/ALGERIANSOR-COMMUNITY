<?php

namespace App\Models;

use App\Enums\Locale;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsTranslatableActivity;
use Database\Factories\CauseFactory;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\Translatable\HasTranslations;

/**
 * An SDG-style cause (the 17 UN goals plus local causes of Ghardaïa), picked as interests and reused by
 * initiatives later. `name`, `short_name` and `description` are translatable (ar|fr|en), falling back to Arabic.
 * SDGs and shared causes have no institution (visible to everyone); local causes belong to an institution (D9).
 *
 * @property int $id
 * @property int|null $institution_id
 * @property string $uuid
 * @property string $slug
 * @property int|null $sdg_number
 * @property string $name
 * @property string|null $short_name
 * @property string|null $description
 * @property string $color Hex colour, e.g. #E5243B
 * @property string|null $icon Filament Heroicon enum case name, e.g. OutlinedHeart
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['institution_id', 'slug', 'sdg_number', 'name', 'short_name', 'description', 'color', 'icon', 'sort_order', 'is_active'])]
class Cause extends Model
{
    /** @use HasFactory<CauseFactory> */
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'sdg_number' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Members interested in the cause.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps(updatedAt: false);
    }

    /**
     * @param  Builder<Cause>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Cause>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    public function isSdg(): bool
    {
        return $this->sdg_number !== null;
    }

    /**
     * SDGs and shared causes (null institution) are visible to every institution (contract D9).
     */
    public static function institutionScopeIncludesShared(): bool
    {
        return true;
    }

    /**
     * Shared by every institution (SDGs and national causes), edited by national administrators only.
     */
    public function isShared(): bool
    {
        return $this->institution_id === null;
    }

    /**
     * The Heroicon enum case stored in `icon`, or null when unset or unknown.
     */
    public function heroicon(): ?Heroicon
    {
        if (blank($this->icon)) {
            return null;
        }

        $constant = Heroicon::class.'::'.$this->icon;

        if (! defined($constant)) {
            return null;
        }

        $case = constant($constant);

        return $case instanceof Heroicon ? $case : null;
    }

    /**
     * Slugs come from the seed data; admin-created causes get one from the English (or French, or Arabic) name.
     */
    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(fn (Cause $cause): string => $cause->slugSource())
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(120)
            ->preventOverwrite()
            ->doNotGenerateSlugsOnUpdate();
    }

    protected function slugSource(): string
    {
        foreach ([Locale::En, Locale::Fr, Locale::Ar] as $locale) {
            $name = $this->getTranslation('name', $locale->value, false);

            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return 'cause';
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
            ->logOnly(['institution_id', 'slug', 'sdg_number', 'name', 'short_name', 'description', 'color', 'icon', 'sort_order', 'is_active'])
            ->useAttributeRawValues(['name', 'short_name', 'description'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
