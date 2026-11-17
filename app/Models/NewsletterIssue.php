<?php

namespace App\Models;

use App\Enums\Locale;
use App\Enums\NewsletterIssueStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Contracts\PlatformLevel;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\NewsletterIssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A newsletter issue (Phase 8 contract §4, ADR P8-G): one locale, sanitized HTML body, sent once to the confirmed
 * subscribers of that locale; only counts are kept (Law 18-07).
 *
 * @property int $id
 * @property string $uuid
 * @property string $subject
 * @property string $body
 * @property Locale $locale
 * @property NewsletterIssueStatus $status
 * @property int $recipients_count
 * @property int $sent_count
 * @property int $failed_count
 * @property string|null $batch_id
 * @property int|null $created_by
 * @property int|null $sent_by
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $creator
 * @property-read User|null $sender
 */
#[Fillable([
    'subject',
    'body',
    'locale',
    'status',
    'recipients_count',
    'sent_count',
    'failed_count',
    'batch_id',
    'created_by',
    'sent_by',
    'started_at',
    'finished_at',
])]
class NewsletterIssue extends Model implements PlatformLevel
{
    /** @use HasFactory<NewsletterIssueFactory> */
    use HasFactory, HasPublicUuid;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'recipients_count' => 0,
        'sent_count' => 0,
        'failed_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'locale' => Locale::class,
            'status' => NewsletterIssueStatus::class,
            'recipients_count' => 'integer',
            'sent_count' => 'integer',
            'failed_count' => 'integer',
            'created_by' => 'integer',
            'sent_by' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by')->withoutGlobalScope(InstitutionScope::class);
    }

    public function canBeSent(): bool
    {
        return $this->status === NewsletterIssueStatus::Draft;
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [NewsletterIssueStatus::Sent, NewsletterIssueStatus::Failed], true);
    }
}
