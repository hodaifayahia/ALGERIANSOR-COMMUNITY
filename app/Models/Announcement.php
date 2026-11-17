<?php

namespace App\Models;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\Community\ContentSanitizer;
use Database\Factories\AnnouncementFactory;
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
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * An announcement (ADR P56-I): national (null institution, a shared row seen by every institution) or of one
 * institution, targeted at an audience (AnnouncementTargeting), optionally scheduled and expiring. The body is rich
 * text sanitised on write and again on output (safeBody()). Attachments live on the private `local` disk.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $institution_id
 * @property int|null $author_id
 * @property string $title
 * @property string $body
 * @property AnnouncementPriority $priority
 * @property AnnouncementAudience $audience
 * @property list<string>|null $audience_roles
 * @property list<string>|null $audience_levels
 * @property int|null $faculty_id
 * @property int|null $department_id
 * @property int|null $space_id
 * @property bool $requires_acknowledgement
 * @property Carbon|null $publish_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $notified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $author
 * @property-read Faculty|null $faculty
 * @property-read Department|null $department
 * @property-read Space|null $space
 * @property-read Collection<int, AnnouncementRead> $reads
 */
#[Fillable([
    'institution_id',
    'author_id',
    'title',
    'body',
    'priority',
    'audience',
    'audience_roles',
    'audience_levels',
    'faculty_id',
    'department_id',
    'space_id',
    'requires_acknowledgement',
    'publish_at',
    'expires_at',
    'notified_at',
])]
class Announcement extends Model implements HasMedia
{
    /** @use HasFactory<AnnouncementFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const string ATTACHMENTS_COLLECTION = 'attachments';

    /**
     * MIME types of the extensions of `asr.announcements.attachment_mimes`.
     *
     * @var array<string, list<string>>
     */
    private const array MIME_TYPES_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'jpeg' => ['image/jpeg'],
        'jpg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * Memoised safeBody(): [raw body hash, sanitised html].
     *
     * @var array{0: string, 1: string}|null
     */
    private ?array $safeBodyCache = null;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'priority' => 'normal',
        'audience' => 'all',
        'requires_acknowledgement' => false,
    ];

    /**
     * National announcements are shared rows, visible from every institution.
     */
    public static function institutionScopeIncludesShared(): bool
    {
        return true;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'author_id' => 'integer',
            'priority' => AnnouncementPriority::class,
            'audience' => AnnouncementAudience::class,
            'audience_roles' => 'array',
            'audience_levels' => 'array',
            'faculty_id' => 'integer',
            'department_id' => 'integer',
            'space_id' => 'integer',
            'requires_acknowledgement' => 'boolean',
            'publish_at' => 'datetime',
            'expires_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public static function attachmentMimeTypes(): array
    {
        $mimes = [];

        foreach ((array) config('asr.announcements.attachment_mimes', []) as $extension) {
            foreach (self::MIME_TYPES_BY_EXTENSION[strtolower((string) $extension)] ?? [] as $mime) {
                $mimes[] = $mime;
            }
        }

        return array_values(array_unique($mimes));
    }

    /**
     * Unscoped: national administrators have no institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * @return BelongsTo<Space, $this>
     */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /**
     * @return HasMany<AnnouncementRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /**
     * Published: no publication date, or one that has passed.
     *
     * @param  Builder<Announcement>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $column = $query->qualifyColumn('publish_at');

        $query->where(fn (Builder $query) => $query->whereNull($column)->orWhere($column, '<=', now()));
    }

    /**
     * Published and not expired.
     *
     * @param  Builder<Announcement>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $column = $query->qualifyColumn('expires_at');

        $query->published()->where(fn (Builder $query) => $query->whereNull($column)->orWhere($column, '>', now()));
    }

    public function isNational(): bool
    {
        return $this->institution_id === null;
    }

    public function isActive(): bool
    {
        return ($this->publish_at === null || ! $this->publish_at->isFuture())
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /**
     * The body re-sanitised for output (render only as `{!! $announcement->safeBody() !!}`), memoised per body.
     */
    public function safeBody(): string
    {
        $body = (string) $this->body;
        $hash = hash('xxh128', $body);

        if ($this->safeBodyCache === null || $this->safeBodyCache[0] !== $hash) {
            $this->safeBodyCache = [$hash, app(ContentSanitizer::class)->sanitize($body)];
        }

        return $this->safeBodyCache[1];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(self::attachmentMimeTypes());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'priority', 'audience', 'publish_at', 'expires_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
