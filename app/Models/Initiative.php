<?php

namespace App\Models;

use App\Enums\InitiativeStatus;
use App\Enums\VolunteerStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\ContentSanitizer;
use Database\Factories\InitiativeFactory;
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
 * A volunteering initiative (ADR P56-L): linked to causes, supervised by a teacher (or an administrator), with
 * sessions, volunteers (immediate sign-up while slots remain) and the hours they log.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int|null $supervisor_id
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property int|null $slots
 * @property InitiativeStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property int|null $active_volunteers_count
 * @property-read User|null $supervisor
 * @property-read Collection<int, Cause> $causes
 * @property-read Collection<int, InitiativeSession> $sessions
 * @property-read Collection<int, InitiativeVolunteer> $volunteers
 * @property-read Collection<int, InitiativeVolunteer> $activeVolunteers
 * @property-read Collection<int, VolunteerHour> $hours
 */
#[Fillable([
    'institution_id',
    'supervisor_id',
    'title',
    'description',
    'location',
    'starts_on',
    'ends_on',
    'slots',
    'status',
])]
class Initiative extends Model
{
    /** @use HasFactory<InitiativeFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes;

    /**
     * Memoised safeDescription(): [raw hash, sanitised html].
     *
     * @var array{0: string, 1: string}|null
     */
    private ?array $safeDescriptionCache = null;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'supervisor_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'slots' => 'integer',
            'status' => InitiativeStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsToMany<Cause, $this>
     */
    public function causes(): BelongsToMany
    {
        return $this->belongsToMany(Cause::class, 'cause_initiative');
    }

    /**
     * @return HasMany<InitiativeSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(InitiativeSession::class)->orderBy('starts_at')->orderBy('id');
    }

    /**
     * @return HasMany<InitiativeVolunteer, $this>
     */
    public function volunteers(): HasMany
    {
        return $this->hasMany(InitiativeVolunteer::class);
    }

    /**
     * @return HasMany<InitiativeVolunteer, $this>
     */
    public function activeVolunteers(): HasMany
    {
        return $this->hasMany(InitiativeVolunteer::class)->where('status', VolunteerStatus::Active->value);
    }

    /**
     * @return HasMany<VolunteerHour, $this>
     */
    public function hours(): HasMany
    {
        return $this->hasMany(VolunteerHour::class);
    }

    /**
     * Slots left, or null without a limit (uses `active_volunteers_count` when loaded with withCount).
     */
    public function slotsLeft(): ?int
    {
        if ($this->slots === null) {
            return null;
        }

        $count = $this->getAttribute('active_volunteers_count') ?? $this->activeVolunteers()->count();

        return max(0, $this->slots - (int) $count);
    }

    public function isSupervisedBy(User $user): bool
    {
        return $this->supervisor_id !== null && $this->supervisor_id === (int) $user->getKey();
    }

    /**
     * The description re-sanitised for output (render only as `{!! $initiative->safeDescription() !!}`), memoised.
     */
    public function safeDescription(): string
    {
        $description = (string) $this->description;
        $hash = hash('xxh128', $description);

        if ($this->safeDescriptionCache === null || $this->safeDescriptionCache[0] !== $hash) {
            $this->safeDescriptionCache = [$hash, app(ContentSanitizer::class)->sanitize($description)];
        }

        return $this->safeDescriptionCache[1];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'starts_on', 'ends_on', 'slots', 'supervisor_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
