<?php

namespace App\Filament\Admin\Resources\Testimonials\Support;

use App\Enums\TestimonialStatus;
use App\Models\PublicPage;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Status transitions of a testimonial (contract §9.2, §8.5, Law 18-07). Each transition re-checks TestimonialPolicy,
 * saves without the generic "updated" audit entry and writes one entry named after the transition instead (log
 * `website`, national-only: testimonials are platform-level).
 *
 * - approve: pending or rejected, with recorded consent → approved (approver and date stored);
 * - reject: pending → rejected with a reason;
 * - archive: any status except archived → archived (no longer public);
 * - withdraw consent: consent fields cleared, photo and consent document deleted, archived.
 */
final class TestimonialWorkflow
{
    public const string EVENT_APPROVED = 'approved';

    public const string EVENT_REJECTED = 'rejected';

    public const string EVENT_ARCHIVED = 'archived';

    public const string EVENT_CONSENT_WITHDRAWN = 'consent_withdrawn';

    public static function approve(Testimonial $testimonial, User $actor): void
    {
        abort_unless($actor->can('approve', $testimonial), 403);

        self::transition($testimonial, $actor, self::EVENT_APPROVED, [
            'status' => TestimonialStatus::Approved,
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public static function reject(Testimonial $testimonial, string $reason, User $actor): void
    {
        abort_unless($actor->can('reject', $testimonial), 403);

        $reason = trim($reason);
        abort_if($reason === '', 422);

        self::transition($testimonial, $actor, self::EVENT_REJECTED, [
            'status' => TestimonialStatus::Rejected,
            'rejection_reason' => $reason,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public static function canArchive(User $actor, Testimonial $testimonial): bool
    {
        return $actor->can('update', $testimonial)
            && $testimonial->status !== TestimonialStatus::Archived
            && ! $testimonial->trashed();
    }

    public static function archive(Testimonial $testimonial, User $actor): void
    {
        abort_unless(self::canArchive($actor, $testimonial), 403);

        self::transition($testimonial, $actor, self::EVENT_ARCHIVED, [
            'status' => TestimonialStatus::Archived,
            'is_featured' => false,
        ]);
    }

    /**
     * Withdrawal of consent: the testimonial stops being public and every personal file of it is erased.
     */
    public static function withdrawConsent(Testimonial $testimonial, User $actor): void
    {
        abort_unless($actor->can('withdrawConsent', $testimonial), 403);

        DB::transaction(function () use ($testimonial, $actor): void {
            self::transition($testimonial, $actor, self::EVENT_CONSENT_WITHDRAWN, [
                'status' => TestimonialStatus::Archived,
                'consent_given_at' => null,
                'consent_photo' => false,
                'consent_video' => false,
                'is_featured' => false,
            ], ['photo' => null, 'consent_document' => null]);

            $testimonial->clearMediaCollection(Testimonial::PHOTO_COLLECTION);
            $testimonial->clearMediaCollection(Testimonial::CONSENT_DOCUMENT_COLLECTION);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $extraChanges  Logged with the new attributes (e.g. deleted files)
     */
    private static function transition(Testimonial $testimonial, User $actor, string $event, array $attributes, array $extraChanges = []): void
    {
        $old = [];
        $new = [];

        foreach ($attributes as $key => $value) {
            $old[$key] = self::loggable($testimonial->getAttribute($key));
            $new[$key] = self::loggable($value);
        }

        activity()->withoutLogging(fn (): bool => $testimonial->forceFill($attributes)->save());

        activity()
            ->useLog(PublicPage::ACTIVITY_LOG)
            ->performedOn($testimonial)
            ->causedBy($actor)
            ->event($event)
            ->withChanges(['attributes' => [...$new, ...$extraChanges], 'old' => $old])
            ->log($event);
    }

    private static function loggable(mixed $value): mixed
    {
        return match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format(DATE_ATOM),
            default => $value,
        };
    }
}
