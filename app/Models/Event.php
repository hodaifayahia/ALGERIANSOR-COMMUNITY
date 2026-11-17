<?php

namespace App\Models;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\ContentSanitizer;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * An event (ADR P56-J): organised by a teacher or an administrator of one institution, on site, online or both, with
 * an optional capacity (then a waiting list) and registration deadline. Public published events are listed on the
 * public site (ADR P56-K).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int|null $organizer_id
 * @property int|null $space_id
 * @property string $title
 * @property string|null $description
 * @property EventType $type
 * @property EventFormat $format
 * @property string|null $location
 * @property string|null $online_url
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $registration_deadline
 * @property int|null $capacity
 * @property bool $waitlist_enabled
 * @property bool $is_public
 * @property EventStatus $status
 * @property Carbon|null $reminder_sent_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property int|null $registered_count
 * @property-read User|null $organizer
 * @property-read Space|null $space
 * @property-read Collection<int, EventRegistration> $registrations
 * @property-read Collection<int, EventRegistration> $activeRegistrations
 */
#[Fillable([
    'institution_id',
    'organizer_id',
    'space_id',
    'title',
    'description',
    'type',
    'format',
    'location',
    'online_url',
    'starts_at',
    'ends_at',
    'registration_deadline',
    'capacity',
    'waitlist_enabled',
    'is_public',
    'status',
    'reminder_sent_at',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, LogsActivity, SoftDeletes;

    /**
     * Memoised safeDescription(): [raw hash, sanitised html].
     *
     * @var array{0: string, 1: string}|null
     */
    private ?array $safeDescriptionCache = null;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'waitlist_enabled' => true,
        'is_public' => false,
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'organizer_id' => 'integer',
            'space_id' => 'integer',
            'type' => EventType::class,
            'format' => EventFormat::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'capacity' => 'integer',
            'waitlist_enabled' => 'boolean',
            'is_public' => 'boolean',
            'status' => EventStatus::class,
            'reminder_sent_at' => 'datetime',
        ];
    }

    /**
     * Unscoped (national administrators organise too) and with deleted accounts.
     *
     * @return BelongsTo<User, $this>
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * Registered or waitlisted.
     *
     * @return HasMany<EventRegistration, $this>
     */
    public function activeRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class)
            ->whereIn('status', [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value]);
    }

    /**
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), EventStatus::Published->value);
    }

    /**
     * Not ended yet.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where($query->qualifyColumn('ends_at'), '>', now());
    }

    /**
     * Listed on the public site.
     *
     * @param  Builder<Event>  $query
     */
    #[Scope]
    protected function public(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_public'), true);
    }

    /**
     * Registrations holding a seat (uses `registered_count` when loaded with withCount).
     */
    public function registeredCount(): int
    {
        $count = $this->getAttribute('registered_count');

        if ($count !== null) {
            return (int) $count;
        }

        return $this->registrations()->where('status', RegistrationStatus::Registered->value)->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->registeredCount() >= $this->capacity;
    }

    /**
     * Seats left, or null without a capacity.
     */
    public function seatsLeft(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->registeredCount());
    }

    /**
     * Published, not started and before the registration deadline.
     */
    public function registrationOpen(): bool
    {
        return $this->status === EventStatus::Published
            && $this->starts_at->isFuture()
            && ($this->registration_deadline === null || $this->registration_deadline->isFuture());
    }

    public function hasStarted(): bool
    {
        return ! $this->starts_at->isFuture();
    }

    public function hasEnded(): bool
    {
        return ! $this->ends_at->isFuture();
    }

    public function isOrganisedBy(User $user): bool
    {
        return $this->organizer_id !== null && $this->organizer_id === (int) $user->getKey();
    }

    /**
     * The description re-sanitised for output (render only as `{!! $event->safeDescription() !!}`), memoised.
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
            ->logOnly(['title', 'status', 'starts_at', 'ends_at', 'capacity', 'is_public'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
