<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\EventRegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A member's registration for an event (ADR P56-J): holding a seat, waitlisted or cancelled, with a random 32-character
 * ticket code (QR) and the check-in. Its institution is its event's.
 *
 * @property int $id
 * @property string $uuid
 * @property int $event_id
 * @property int $user_id
 * @property RegistrationStatus $status
 * @property string $ticket_code
 * @property Carbon|null $checked_in_at
 * @property int|null $checked_in_by
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Event|null $event
 * @property-read User|null $user
 * @property-read User|null $checker
 */
#[Fillable([
    'event_id',
    'user_id',
    'status',
    'ticket_code',
    'checked_in_at',
    'checked_in_by',
    'cancelled_at',
])]
class EventRegistration extends Model
{
    /** @use HasFactory<EventRegistrationFactory> */
    use HasFactory, HasPublicUuid;

    protected static function booted(): void
    {
        static::creating(function (EventRegistration $registration): void {
            if (blank($registration->getAttribute('ticket_code'))) {
                $registration->setAttribute('ticket_code', Str::random(32));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'user_id' => 'integer',
            'status' => RegistrationStatus::class,
            'checked_in_at' => 'datetime',
            'checked_in_by' => 'integer',
            'cancelled_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * Who checked the member in.
     *
     * @return BelongsTo<User, $this>
     */
    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @param  Builder<EventRegistration>  $query
     */
    #[Scope]
    protected function registered(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), RegistrationStatus::Registered->value);
    }

    /**
     * @param  Builder<EventRegistration>  $query
     */
    #[Scope]
    protected function waitlisted(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), RegistrationStatus::Waitlisted->value);
    }

    /**
     * Registered or waitlisted.
     *
     * @param  Builder<EventRegistration>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('status'), [RegistrationStatus::Registered->value, RegistrationStatus::Waitlisted->value]);
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }
}
