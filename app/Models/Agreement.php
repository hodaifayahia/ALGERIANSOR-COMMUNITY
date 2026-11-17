<?php

namespace App\Models;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Concerns\LogsPlatformActivity;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\AgreementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
use Spatie\Translatable\HasTranslations;

/**
 * A partnership agreement of the registry (Phase 8 contract §4, ADR P8-A/P8-D): platform-level, optionally with a
 * partner organisation and a linked institution (plain FK, not a scope). The `is_primary` row is the ASR agreement
 * read by RegistryAgreementSource. JSON shapes follow the former `agreement_*` settings: parties `{name: tr,
 * represented_by: tr}`, commitments `{party, text: tr, progress 0-100}`, signatories `{party, name: tr, title: tr}`.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $organization_id
 * @property int|null $institution_id
 * @property string $title
 * @property AgreementType|null $type
 * @property AgreementStatus $status
 * @property string|null $reference
 * @property Carbon|null $signed_at
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 * @property string|null $objectives
 * @property list<array<string, mixed>>|null $parties
 * @property list<array<string, mixed>>|null $commitments
 * @property list<array<string, mixed>>|null $signatories
 * @property string|null $responsible_persons
 * @property bool $is_primary
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Organization|null $organization
 * @property-read Institution|null $institution
 * @property-read User|null $creator
 */
#[Fillable([
    'organization_id',
    'institution_id',
    'title',
    'type',
    'status',
    'reference',
    'signed_at',
    'start_date',
    'end_date',
    'objectives',
    'parties',
    'commitments',
    'signatories',
    'responsible_persons',
    'is_primary',
    'created_by',
])]
class Agreement extends Model implements HasMedia, PlatformLevel
{
    /** @use HasFactory<AgreementFactory> */
    use HasFactory, HasPublicUuid, HasTranslations, InteractsWithMedia, LogsPlatformActivity, SoftDeletes;

    public const string DOCUMENT_COLLECTION = 'signed_document';

    /**
     * @var list<string>
     */
    public array $translatable = ['title', 'objectives'];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'proposed',
        'is_primary' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'institution_id' => 'integer',
            'type' => AgreementType::class,
            'status' => AgreementStatus::class,
            'signed_at' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'parties' => 'array',
            'commitments' => 'array',
            'signatories' => 'array',
            'is_primary' => 'boolean',
            'created_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class)->withTrashed();
    }

    /**
     * The linked institution (not a scope).
     *
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * The ASR agreement (oldest first when several are flagged).
     *
     * @param  Builder<Agreement>  $query
     */
    #[Scope]
    protected function primary(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_primary'), true)->orderBy($query->qualifyColumn('id'));
    }

    /**
     * @param  Builder<Agreement>  $query
     */
    #[Scope]
    protected function forOrganization(Builder $query, int $organizationId): void
    {
        $query->where($query->qualifyColumn('organization_id'), $organizationId);
    }

    public function isExpired(): bool
    {
        return $this->end_date !== null && $this->end_date->isPast() && ! $this->end_date->isToday();
    }

    public function hasDocument(): bool
    {
        return $this->getFirstMedia(self::DOCUMENT_COLLECTION) !== null;
    }

    /**
     * The signed copy stays on the private disk, served by AgreementFileController.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::DOCUMENT_COLLECTION)
            ->singleFile()
            ->useDisk('local')
            ->acceptsMimeTypes(['application/pdf']);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'organization_id', 'institution_id', 'title', 'type', 'status', 'reference', 'signed_at', 'start_date',
                'end_date', 'objectives', 'parties', 'commitments', 'signatories', 'is_primary',
            ])
            ->useAttributeRawValues(['title', 'objectives'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
