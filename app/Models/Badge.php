<?php

namespace App\Models;

use App\Enums\BadgeMetric;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\BadgeFactory;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A badge of the national catalogue (Phase 8 contract §4, ADR P8-I): rule (metric, threshold) or manual only
 * (threshold null); awarded once per member, never revoked automatically. Icon = a Heroicon case name.
 *
 * @property int $id
 * @property string $uuid
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property string $icon
 * @property string $color
 * @property BadgeMetric|null $metric
 * @property int|null $threshold
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read UserBadge|null $pivot
 */
#[Fillable([
    'key',
    'name',
    'description',
    'icon',
    'color',
    'metric',
    'threshold',
    'is_active',
    'sort_order',
])]
class Badge extends Model implements PlatformLevel
{
    /** @use HasFactory<BadgeFactory> */
    use HasFactory, HasPublicUuid, HasTranslations, SoftDeletes;

    /**
     * @var list<string>
     */
    public array $translatable = ['name', 'description'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'color' => 'primary',
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metric' => BadgeMetric::class,
            'threshold' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Holders of the badge. Unscoped: the catalogue is national.
     *
     * @return BelongsToMany<User, $this, UserBadge>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'badge_user')
            ->using(UserBadge::class)
            ->withPivot(['id', 'awarded_at', 'awarded_by', 'reason'])
            ->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<Badge>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * Badges with a threshold rule (awarded by BadgeAwarder::evaluate()).
     *
     * @param  Builder<Badge>  $query
     */
    #[Scope]
    protected function automatic(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('metric'))->whereNotNull($query->qualifyColumn('threshold'));
    }

    public function isAutomatic(): bool
    {
        return $this->metric !== null && $this->threshold !== null;
    }

    /**
     * The Heroicon of the badge (a trophy when the stored name is unknown).
     */
    public function heroicon(): Heroicon
    {
        foreach (Heroicon::cases() as $case) {
            if ($case->name === $this->icon) {
                return $case;
            }
        }

        return Heroicon::OutlinedTrophy;
    }
}
