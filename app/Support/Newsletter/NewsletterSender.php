<?php

namespace App\Support\Newsletter;

use App\Enums\Locale;
use App\Enums\NewsletterIssueStatus;
use App\Jobs\SendNewsletterChunk;
use App\Mail\NewsletterIssueMail;
use App\Models\NewsletterIssue;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\Community\ContentSanitizer;
use App\Support\News\NewsException;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Sends newsletter issues (Phase 8 contract §6, ADR P8-G). A test copy goes to the actor's own address. The real send
 * happens once: the draft → sending switch is a conditional update (two concurrent clicks cannot both win), the
 * recipients are the confirmed subscribers of the issue's locale at that moment, queued in chunks
 * (`asr.newsletter.chunk_size`) as one Bus batch that tolerates failures; the batch's `finally` marks the issue sent,
 * or failed when every mail failed. Only counts are kept (Law 18-07). At most `asr.newsletter.sends_per_hour` sends
 * per actor (`newsletter-send:{user id}`).
 */
final class NewsletterSender
{
    public const string EVENT_SENT = 'newsletter_sent';

    public function __construct(private readonly ContentSanitizer $sanitizer) {}

    /**
     * Creates or updates a draft: subject, locale and the sanitized body.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(User $actor, ?NewsletterIssue $issue, array $data): NewsletterIssue
    {
        if ($issue === null) {
            Gate::forUser($actor)->authorize('create', NewsletterIssue::class);
            $issue = new NewsletterIssue(['status' => NewsletterIssueStatus::Draft, 'created_by' => $actor->getKey()]);
        } else {
            Gate::forUser($actor)->authorize('update', $issue);
        }

        $locale = $data['locale'] ?? Locale::default();

        $issue->fill([
            'subject' => trim(strip_tags((string) ($data['subject'] ?? ''))),
            'locale' => $locale instanceof Locale ? $locale : Locale::from((string) $locale),
            'body' => $this->sanitizer->sanitize((string) ($data['body'] ?? '')),
        ])->save();

        return $issue;
    }

    public function sendTest(User $actor, NewsletterIssue $issue): void
    {
        Gate::forUser($actor)->authorize('sendTest', $issue);

        Mail::to($actor->email)->send(new NewsletterIssueMail($issue));
    }

    public function send(User $actor, NewsletterIssue $issue): void
    {
        Gate::forUser($actor)->authorize('send', $issue);

        $sent = RateLimiter::attempt(
            'newsletter-send:'.$actor->getKey(),
            (int) config('asr.newsletter.sends_per_hour', 3),
            fn (): bool => $this->dispatch($actor, $issue),
            3600,
        );

        if ($sent === false) {
            throw new NewsException((string) __('newsletter.errors.rate_limited'));
        }

        $issue->refresh();
    }

    /**
     * Confirmed subscribers of the issue's locale (what "send now" would reach).
     */
    public function recipientCount(NewsletterIssue $issue): int
    {
        return NewsletterSubscriber::query()->confirmed()->where('locale', $issue->locale->value)->count();
    }

    /**
     * Closes the send once the batch has finished: sent, or failed when no mail went out.
     */
    public function finish(int $issueId): void
    {
        $issue = NewsletterIssue::query()->find($issueId);

        if ($issue === null || $issue->status !== NewsletterIssueStatus::Sending) {
            return;
        }

        $issue->forceFill([
            'status' => $issue->sent_count === 0 && $issue->failed_count > 0 ? NewsletterIssueStatus::Failed : NewsletterIssueStatus::Sent,
            'finished_at' => now(),
        ])->save();
    }

    private function dispatch(User $actor, NewsletterIssue $issue): bool
    {
        $ids = NewsletterSubscriber::query()
            ->confirmed()
            ->where('locale', $issue->locale->value)
            ->orderBy('id')
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        if ($ids === []) {
            throw new NewsException((string) __('newsletter.errors.no_recipients'));
        }

        $claimed = NewsletterIssue::query()
            ->whereKey($issue->getKey())
            ->where('status', NewsletterIssueStatus::Draft->value)
            ->update([
                'status' => NewsletterIssueStatus::Sending->value,
                'recipients_count' => count($ids),
                'sent_count' => 0,
                'failed_count' => 0,
                'sent_by' => $actor->getKey(),
                'started_at' => now(),
                'finished_at' => null,
                'updated_at' => now(),
            ]);

        if ($claimed !== 1) {
            throw new NewsException((string) __('newsletter.errors.already_sent'));
        }

        $issueId = (int) $issue->getKey();
        $jobs = array_map(
            fn (array $chunk): SendNewsletterChunk => new SendNewsletterChunk($issueId, array_values($chunk)),
            array_chunk($ids, max(1, (int) config('asr.newsletter.chunk_size', 100))),
        );

        $batch = Bus::batch($jobs)
            ->name('newsletter-issue-'.$issueId)
            ->allowFailures()
            ->finally(static function (Batch $batch) use ($issueId): void {
                app(NewsletterSender::class)->finish($issueId);
            })
            ->dispatch();

        NewsletterIssue::query()->whereKey($issueId)->update(['batch_id' => $batch->id]);

        activity()
            ->performedOn($issue)
            ->causedBy($actor)
            ->event(self::EVENT_SENT)
            ->withProperties(['locale' => $issue->locale->value, 'recipients' => count($ids)])
            ->log(self::EVENT_SENT);

        return true;
    }
}
