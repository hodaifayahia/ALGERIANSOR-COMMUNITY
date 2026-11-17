<?php

namespace App\Models;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\ContentReportFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A member's report of a post or a comment (Phase 4 contract §4, ADR P4-H); one per reporter and target. Its
 * institution is its target's. Resolved reports are pruned after `asr.community.report_retention_days` (Law 18-07).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property string $reportable_type
 * @property int $reportable_id
 * @property int $user_id
 * @property ReportReason $reason
 * @property string|null $details
 * @property ReportStatus $status
 * @property int|null $resolved_by
 * @property Carbon|null $resolved_at
 * @property string|null $resolution_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Post|Comment|null $reportable
 * @property-read User|null $reporter
 * @property-read User|null $resolver
 */
#[Fillable(['institution_id', 'reportable_type', 'reportable_id', 'user_id', 'reason', 'details', 'status', 'resolved_by', 'resolved_at', 'resolution_note'])]
class ContentReport extends Model
{
    /** @use HasFactory<ContentReportFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, MassPrunable;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'open',
    ];

    protected static function booted(): void
    {
        static::creating(function (ContentReport $report): void {
            if ($report->getAttribute('institution_id') !== null || $report->reportable_type === null) {
                return;
            }

            $class = Model::getActualClassNameForMorph($report->reportable_type);

            if (! in_array($class, [Post::class, Comment::class], true)) {
                return;
            }

            $institutionId = $class::withoutInstitutionScope()->withTrashed()->whereKey($report->reportable_id)->value('institution_id');

            if ($institutionId !== null) {
                $report->setAttribute('institution_id', (int) $institutionId);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'reportable_id' => 'integer',
            'user_id' => 'integer',
            'reason' => ReportReason::class,
            'status' => ReportStatus::class,
            'resolved_by' => 'integer',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * The reported post or comment, soft-deleted ones included (MorphTo buffers withTrashed() for each type).
     *
     * @return MorphTo<Model, $this>
     */
    public function reportable(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The administrator or moderator who resolved the report, whatever their institution or deletion.
     *
     * @return BelongsTo<User, $this>
     */
    public function resolver(): BelongsTo
    {
        /** @var BelongsTo<User, $this> $relation */
        $relation = $this->belongsTo(User::class, 'resolved_by')->withoutGlobalScope(InstitutionScope::class);

        return $relation->withTrashed();
    }

    /**
     * @param  Builder<ContentReport>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), ReportStatus::Open->value);
    }

    /**
     * @param  Builder<ContentReport>  $query
     */
    #[Scope]
    protected function forTarget(Builder $query, Post|Comment $target): void
    {
        $query->where($query->qualifyColumn('reportable_type'), $target->getMorphClass())
            ->where($query->qualifyColumn('reportable_id'), $target->getKey());
    }

    /**
     * Resolved reports older than the retention period (Law 18-07). Open reports are never pruned.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = max(1, (int) config('asr.community.report_retention_days', 180));

        return static::withoutInstitutionScope()
            ->where('status', '!=', ReportStatus::Open->value)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<', now()->subDays($days));
    }
}
