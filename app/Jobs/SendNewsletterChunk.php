<?php

namespace App\Jobs;

use App\Mail\NewsletterIssueMail;
use App\Models\NewsletterIssue;
use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one newsletter issue to one chunk of subscribers (Phase 8 contract §6, ADR P8-G): re-reads the subscribers
 * (deleted or no longer confirmed ones are skipped), one NewsletterIssueMail each, atomic sent/failed counters. A
 * failed mail is reported and counted, never retried (no subscriber gets the issue twice).
 */
class SendNewsletterChunk implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    /**
     * @param  list<int>  $subscriberIds
     */
    public function __construct(
        public int $issueId,
        public array $subscriberIds,
    ) {}

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $issue = NewsletterIssue::query()->find($this->issueId);

        if ($issue === null) {
            return;
        }

        $subscribers = NewsletterSubscriber::query()
            ->confirmed()
            ->where('locale', $issue->locale->value)
            ->whereKey($this->subscriberIds)
            ->orderBy('id')
            ->get();

        foreach ($subscribers as $subscriber) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterIssueMail($issue, $subscriber));
                NewsletterIssue::query()->whereKey($this->issueId)->increment('sent_count');
            } catch (Throwable $exception) {
                report($exception);
                NewsletterIssue::query()->whereKey($this->issueId)->increment('failed_count');
            }
        }
    }
}
