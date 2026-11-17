<?php

namespace App\Models;

use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Enums\Locale;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A message sent through the public contact form (admin inbox, future help desk). No IP address or user agent is
 * stored; the activity log records only status and assignment changes, never the message.
 *
 * @property int $id
 * @property string $uuid
 * @property ContactCategory $category
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $organization
 * @property string $subject
 * @property string $message
 * @property Locale $locale
 * @property ContactMessageStatus $status
 * @property int|null $user_id
 * @property int|null $assigned_to
 * @property Carbon|null $handled_at
 * @property string|null $admin_note
 * @property string $consent_version
 * @property Carbon $consented_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $user
 * @property-read User|null $assignee
 */
#[Fillable([
    'category',
    'name',
    'email',
    'phone',
    'organization',
    'subject',
    'message',
    'locale',
    'status',
    'user_id',
    'assigned_to',
    'handled_at',
    'admin_note',
    'consent_version',
    'consented_at',
])]
class ContactMessage extends Model implements PlatformLevel
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory, HasPublicUuid, LogsPlatformActivity, SoftDeletes;

    public const string ACTIVITY_LOG = 'engagement';

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'new',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => ContactCategory::class,
            'status' => ContactMessageStatus::class,
            'locale' => Locale::class,
            'user_id' => 'integer',
            'assigned_to' => 'integer',
            'handled_at' => 'datetime',
            'consented_at' => 'datetime',
        ];
    }

    /**
     * The signed-in member who wrote the message, whatever their institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * New or in progress.
     *
     * @param  Builder<ContactMessage>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('status'), [
            ContactMessageStatus::New->value,
            ContactMessageStatus::InProgress->value,
        ]);
    }

    /**
     * Only the handling state: the message itself is personal data and never copied into the audit trail.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(self::ACTIVITY_LOG)
            ->logOnly(['status', 'assigned_to'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
