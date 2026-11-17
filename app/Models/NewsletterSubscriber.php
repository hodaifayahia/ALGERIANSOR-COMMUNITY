<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\NewsletterSubscriberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * A newsletter address (explicit consent + double opt-in, Law 18-07). Unsubscribing deletes the row. Not written to
 * the activity log (personal data); no IP address is stored.
 *
 * @property int $id
 * @property string $uuid
 * @property string $email Stored lower-cased
 * @property Locale $locale
 * @property NewsletterSubscriptionStatus $status
 * @property string|null $source Form placement
 * @property string $consent_version
 * @property Carbon $consented_at
 * @property Carbon|null $confirmation_sent_at
 * @property Carbon|null $confirmed_at
 * @property int|null $user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
#[Fillable([
    'email',
    'locale',
    'status',
    'source',
    'consent_version',
    'consented_at',
    'confirmation_sent_at',
    'confirmed_at',
    'user_id',
])]
class NewsletterSubscriber extends Model implements PlatformLevel
{
    /** @use HasFactory<NewsletterSubscriberFactory> */
    use HasFactory, HasPublicUuid;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'status' => NewsletterSubscriptionStatus::class,
            'consented_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'user_id' => 'integer',
        ];
    }

    /**
     * Addresses are compared and stored lower-cased (one row per mailbox).
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: static fn (string $value): string => mb_strtolower(trim($value)),
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * Double opt-in link (temporary signed URL, `asr.privacy.newsletter_confirmation_hours`).
     */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addHours((int) config('asr.privacy.newsletter_confirmation_hours', 48)),
            ['subscriber' => $this->uuid],
        );
    }

    /**
     * One-click unsubscribe link (signed, no expiry: it must keep working in every mail ever sent).
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $this->uuid]);
    }

    /**
     * @param  Builder<NewsletterSubscriber>  $query
     */
    #[Scope]
    protected function confirmed(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), NewsletterSubscriptionStatus::Confirmed->value);
    }

    /**
     * @param  Builder<NewsletterSubscriber>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), NewsletterSubscriptionStatus::Pending->value);
    }
}
