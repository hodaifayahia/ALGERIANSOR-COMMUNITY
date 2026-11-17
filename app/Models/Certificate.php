<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use App\Enums\CertificateType;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use App\Support\PublicSite\LocalizedUrl;
use App\Support\Recognition\CertificateCode;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * A certificate issued to a member (Phase 8 contract §4, ADR P8-K): public code `ASR-XXXX-XXXX`, holder name and
 * translatable title snapshotted at issue, optional subject (event, initiative, project), revocable (kept and
 * verifiable as revoked). Institution-scoped (the holder's institution); purge force-deletes it.
 *
 * @property int $id
 * @property string $uuid
 * @property string $code
 * @property int $institution_id
 * @property int $user_id
 * @property CertificateType $type
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $holder_name
 * @property string $title
 * @property string|null $hours
 * @property Carbon $issued_at
 * @property int|null $issued_by
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property string|null $revocation_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Model|null $subject
 * @property-read User|null $issuer
 * @property-read User|null $revoker
 */
#[Fillable([
    'code',
    'institution_id',
    'user_id',
    'type',
    'subject_type',
    'subject_id',
    'holder_name',
    'title',
    'hours',
    'issued_at',
    'issued_by',
    'revoked_at',
    'revoked_by',
    'revocation_reason',
])]
class Certificate extends Model
{
    /** @use HasFactory<CertificateFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, HasTranslations;

    /**
     * @var list<string>
     */
    public array $translatable = ['title'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'user_id' => 'integer',
            'type' => CertificateType::class,
            'subject_id' => 'integer',
            'hours' => 'decimal:2',
            'issued_at' => 'datetime',
            'issued_by' => 'integer',
            'revoked_at' => 'datetime',
            'revoked_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<Certificate>  $query
     */
    #[Scope]
    protected function notRevoked(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('revoked_at'));
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function status(): CertificateStatus
    {
        return $this->isRevoked() ? CertificateStatus::Revoked : CertificateStatus::Valid;
    }

    /**
     * The public verification page of the certificate in the current locale.
     */
    public function verifyUrl(): string
    {
        return LocalizedUrl::route('certificates.verify', ['code' => $this->code]);
    }

    public function printUrl(): string
    {
        return route('certificates.print', ['certificate' => $this->uuid]);
    }

    /**
     * A new unique code (`ASR-XXXX-XXXX`).
     */
    public static function generateCode(): string
    {
        return app(CertificateCode::class)->generate();
    }
}
