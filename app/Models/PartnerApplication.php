<?php

namespace App\Models;

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnershipInterest;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\PartnerApplicationFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A public "Become a partner" application (ADR-044): pending → approved (creates the organisation and the partner's
 * account) or rejected. Platform-level (D11): not institution-scoped, reviewed by national administrators.
 *
 * The applicant has no account: notifications are routed to `contact_email` in the applicant's locale, and the
 * acknowledgment e-mail carries a signed withdrawal link (D22). No IP address or user agent is stored.
 *
 * Status, review, link and anonymisation columns are written with forceFill() by the partner actions only.
 * The audit trail never records contact data.
 *
 * @property int $id
 * @property string $uuid
 * @property PartnerApplicationStatus $status
 * @property string $organization_name
 * @property OrganizationType $organization_type
 * @property string|null $website
 * @property string|null $city
 * @property string $contact_name
 * @property string|null $contact_name_ar
 * @property string|null $contact_role
 * @property string $contact_email
 * @property string|null $contact_phone
 * @property Collection<int, PartnershipInterest> $interests
 * @property string|null $message
 * @property string $locale
 * @property Carbon $privacy_consent_at
 * @property Carbon $terms_accepted_at
 * @property string $consent_version
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $decision_note
 * @property int|null $organization_id
 * @property int|null $user_id
 * @property Carbon|null $contact_anonymised_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $reviewer
 * @property-read Organization|null $organization
 * @property-read User|null $user
 */
#[Fillable([
    'organization_name',
    'organization_type',
    'website',
    'city',
    'contact_name',
    'contact_name_ar',
    'contact_role',
    'contact_email',
    'contact_phone',
    'interests',
    'message',
    'locale',
    'privacy_consent_at',
    'terms_accepted_at',
    'consent_version',
])]
class PartnerApplication extends Model implements HasLocalePreference
{
    /** @use HasFactory<PartnerApplicationFactory> */
    use HasFactory, HasPublicUuid, LogsActivity, Notifiable, SoftDeletes;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'locale' => 'ar',
    ];

    /**
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => PartnerApplicationStatus::class,
            'organization_type' => OrganizationType::class,
            'interests' => AsEnumCollection::of(PartnershipInterest::class),
            'privacy_consent_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'contact_anonymised_at' => 'datetime',
        ];
    }

    /**
     * The administrator who approved or rejected the application. Unscoped (D19): showing who acted is an audit need.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The partner account created by the approval. Unscoped (D19): partner users have no institution.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<PartnerApplication>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), PartnerApplicationStatus::Pending->value);
    }

    public function isPending(): bool
    {
        return $this->status === PartnerApplicationStatus::Pending;
    }

    /**
     * Signed link that lets the applicant withdraw a pending application (Law 18-07 right, D22).
     */
    public function withdrawalUrl(): string
    {
        return URL::temporarySignedRoute(
            'partners.withdraw.show',
            now()->addDays((int) config('asr.partners.withdraw_link_days')),
            ['application' => $this->uuid],
        );
    }

    public function routeNotificationForMail(): string
    {
        return $this->contact_email;
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Audit trail: the review outcome only, never the applicant's contact data.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'decision_note', 'reviewed_by', 'organization_id', 'user_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
