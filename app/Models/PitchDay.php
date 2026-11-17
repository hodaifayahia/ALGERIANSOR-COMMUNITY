<?php

namespace App\Models;

use App\Enums\PitchDayStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\PitchDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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

/**
 * A pitch day (Phase 7 contract §4): jurors score the entries (MFI journeys at stage ≥ pitch); closing ranks them and
 * marks the top `winners_count` winners.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int|null $event_id
 * @property string $title
 * @property string|null $description
 * @property Carbon $held_on
 * @property PitchDayStatus $status
 * @property int $winners_count
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Event|null $event
 * @property-read Collection<int, User> $jurors
 * @property-read Collection<int, PitchEntry> $entries
 */
#[Fillable(['institution_id', 'event_id', 'title', 'description', 'held_on', 'status', 'winners_count', 'closed_at'])]
class PitchDay extends Model
{
    /** @use HasFactory<PitchDayFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'winners_count' => 3,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'event_id' => 'integer',
            'held_on' => 'date',
            'status' => PitchDayStatus::class,
            'winners_count' => 'integer',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function jurors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'pitch_day_jurors')
            ->withoutGlobalScope(InstitutionScope::class)
            ->withPivot('created_at');
    }

    /**
     * Ranked entries first (rank ascending), unranked last.
     *
     * @return HasMany<PitchEntry, $this>
     */
    public function entries(): HasMany
    {
        $rank = $this->getConnection()->getQueryGrammar()->wrap('pitch_entries.rank');

        return $this->hasMany(PitchEntry::class)
            ->orderByRaw("CASE WHEN {$rank} IS NULL THEN 1 ELSE 0 END")
            ->orderBy('rank')
            ->orderBy('id');
    }

    public function isJuror(User $user): bool
    {
        if ($this->relationLoaded('jurors')) {
            return $this->jurors->contains('id', (int) $user->getKey());
        }

        return $this->jurors()->whereKey($user->getKey())->exists();
    }

    public function isClosed(): bool
    {
        return $this->status === PitchDayStatus::Closed;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'held_on'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
