<?php

namespace App\Models;

use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Models\Concerns\HasPublicImageConversions;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * A testimonial shown on the public site once approved with recorded consent (Law 18-07). The photo is shown only
 * with photo consent; the signed consent document lives on the private disk and is never public.
 *
 * @property int $id
 * @property string $uuid
 * @property TestimonialAudience $audience
 * @property string $author_name
 * @property string|null $author_role
 * @property string|null $context
 * @property string $quote
 * @property int|null $user_id
 * @property int|null $organization_id
 * @property string|null $video_url
 * @property TestimonialStatus $status
 * @property Carbon|null $consent_given_at
 * @property bool $consent_photo
 * @property bool $consent_video
 * @property string|null $consent_note
 * @property int|null $consent_recorded_by
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property string|null $rejection_reason
 * @property bool $is_featured
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $user
 * @property-read Organization|null $organization
 * @property-read User|null $approver
 * @property-read User|null $consentRecorder
 */
#[Fillable([
    'audience',
    'author_name',
    'author_role',
    'context',
    'quote',
    'user_id',
    'organization_id',
    'video_url',
    'status',
    'consent_given_at',
    'consent_photo',
    'consent_video',
    'consent_note',
    'consent_recorded_by',
    'approved_by',
    'approved_at',
    'rejection_reason',
    'is_featured',
    'sort_order',
])]
#[Hidden(['consent_note'])]
class Testimonial extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory, HasPublicImageConversions, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity, SoftDeletes;

    public const string PHOTO_COLLECTION = 'photo';

    public const string CONSENT_DOCUMENT_COLLECTION = 'consent_document';

    /**
     * @var list<string>
     */
    public const array CONSENT_DOCUMENT_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    /**
     * @var list<string>
     */
    public array $translatable = ['author_name', 'author_role', 'context', 'quote'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'consent_photo' => false,
        'consent_video' => false,
        'is_featured' => false,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => TestimonialAudience::class,
            'status' => TestimonialStatus::class,
            'user_id' => 'integer',
            'organization_id' => 'integer',
            'consent_given_at' => 'datetime',
            'consent_photo' => 'boolean',
            'consent_video' => 'boolean',
            'consent_recorded_by' => 'integer',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * The member who gave the testimonial, whatever their institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * The partner organisation of a partner testimonial (Phase 2 table).
     *
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function consentRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consent_recorded_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<Testimonial>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), TestimonialStatus::Approved->value)
            ->whereNotNull($query->qualifyColumn('consent_given_at'));
    }

    /**
     * @param  Builder<Testimonial>  $query
     * @param  TestimonialAudience|list<TestimonialAudience>|null  $audiences  null = every audience
     */
    #[Scope]
    protected function forAudience(Builder $query, TestimonialAudience|array|null $audiences): void
    {
        if ($audiences === null) {
            return;
        }

        $audiences = is_array($audiences) ? $audiences : [$audiences];

        $query->whereIn(
            $query->qualifyColumn('audience'),
            array_map(static fn (TestimonialAudience $audience): string => $audience->value, $audiences),
        );
    }

    public function hasConsent(): bool
    {
        return $this->consent_given_at !== null;
    }

    public function canShowPhoto(): bool
    {
        return $this->consent_photo && $this->hasConsent();
    }

    public function registerMediaCollections(): void
    {
        $this->addPublicImageCollection(self::PHOTO_COLLECTION);

        $this->addMediaCollection(self::CONSENT_DOCUMENT_COLLECTION)
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(self::CONSENT_DOCUMENT_MIME_TYPES);
    }

    /**
     * Conversions only for the photo: the consent document is never converted nor published.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->registerPublicImageConversions([self::PHOTO_COLLECTION], queued: false);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(PublicPage::ACTIVITY_LOG)
            ->logOnly([
                'audience', 'author_name', 'author_role', 'context', 'quote', 'user_id', 'organization_id', 'video_url',
                'status', 'consent_given_at', 'consent_photo', 'consent_video', 'approved_by', 'approved_at',
                'rejection_reason', 'is_featured', 'sort_order',
            ])
            ->useAttributeRawValues(['author_name', 'author_role', 'context', 'quote'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
