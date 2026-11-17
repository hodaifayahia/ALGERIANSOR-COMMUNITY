<?php

namespace App\Models;

use App\Enums\VolunteerStatus;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\InitiativeVolunteerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member volunteering in an initiative: active, withdrawn or removed by the supervisor.
 *
 * @property int $id
 * @property int $initiative_id
 * @property int $user_id
 * @property VolunteerStatus $status
 * @property Carbon $joined_at
 * @property int|null $removed_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Initiative|null $initiative
 * @property-read User|null $user
 * @property-read User|null $remover
 */
#[Fillable(['initiative_id', 'user_id', 'status', 'joined_at', 'removed_by'])]
class InitiativeVolunteer extends Model
{
    /** @use HasFactory<InitiativeVolunteerFactory> */
    use HasFactory;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initiative_id' => 'integer',
            'user_id' => 'integer',
            'status' => VolunteerStatus::class,
            'joined_at' => 'datetime',
            'removed_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Initiative, $this>
     */
    public function initiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function remover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @param  Builder<InitiativeVolunteer>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), VolunteerStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === VolunteerStatus::Active;
    }
}
