<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Notifications\Community\ContentAutoHidden;
use App\Settings\CommunitySettings;
use App\Support\Community\CommunityException;
use App\Support\Community\ReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Reports (Phase 4 contract §6, §10, ADR P4-H): one per reporter and target, rate limited, automatic hiding at the
 * threshold with its audit entry and notification, and the resolution of open reports.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->reports = app(ReportService::class);
});

function moderationActivities(Post|Comment $target, string $event): int
{
    return Activity::withoutGlobalScopes()
        ->where('subject_type', $target->getMorphClass())
        ->where('subject_id', $target->getKey())
        ->where('event', $event)
        ->count();
}

it('files a report on a post or a comment the member can see', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $comment = $world->comments['a']['question'];

    $report = $this->reports->report($world->outsider['a'], $post, ReportReason::Spam, '  إعلان تجاري متكرر  ');
    $this->reports->report($world->student['a'], $comment, ReportReason::Harassment);

    expect($report->status)->toBe(ReportStatus::Open)
        ->and($report->institution_id)->toBe($world->a->id)
        ->and($report->details)->toBe('إعلان تجاري متكرر')
        ->and($report->reportable->is($post))->toBeTrue()
        ->and($this->reports->openCount($post))->toBe(1)
        ->and($this->reports->openCount($comment))->toBe(1);
});

it('accepts a single report per member and target', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    $this->reports->report($world->outsider['a'], $post, ReportReason::Spam);

    expect(fn () => $this->reports->report($world->outsider['a'], $post, ReportReason::Hate))
        ->toThrow(CommunityException::class, __('community.errors.already_reported'));

    expect(ContentReport::withoutInstitutionScope()->count())->toBe(1);
});

it('refuses reports of one’s own content and of content the member cannot see', function (): void {
    $world = $this->world;

    expect(fn () => $this->reports->report($world->student['a'], $world->posts['a']['discussion'], ReportReason::Spam))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $this->reports->report($world->student['a'], $world->posts['b']['discussion'], ReportReason::Spam))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $this->reports->report($world->outsider['a'], $world->posts['a']['invite'], ReportReason::Spam))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $this->reports->report($world->banned['a'], $world->posts['a']['question'], ReportReason::Spam))
        ->toThrow(AuthorizationException::class);
});

it('rate limits reports per member', function (): void {
    config(['asr.community.limits.reports_per_hour' => 2]);
    $world = $this->world;
    $reporter = $world->outsider['a'];

    $this->reports->report($reporter, $world->posts['a']['discussion'], ReportReason::Spam);
    $this->reports->report($reporter, $world->posts['a']['question'], ReportReason::Spam);

    expect(fn () => $this->reports->report($reporter, $world->posts['a']['resource'], ReportReason::Spam))
        ->toThrow(CommunityException::class, __('community.errors.rate_limited'));
});

it('hides a target automatically at the threshold, audits it and alerts the space’s moderators', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    $this->reports->report($world->outsider['a'], $post, ReportReason::Spam);
    $this->reports->report($world->muted['a'], $post, ReportReason::Spam);

    expect($post->fresh()->hidden_at)->toBeNull();
    Notification::assertNothingSent();

    $this->reports->report($world->requester['a'], $post, ReportReason::Hate);

    $post->refresh();
    expect($post->hidden_at)->not->toBeNull()
        ->and($post->hidden_by)->toBeNull()
        ->and(moderationActivities($post, 'auto_hidden'))->toBe(1);

    Notification::assertSentTo([$world->owner['a'], $world->moderator['a']], ContentAutoHidden::class);
    Notification::assertNotSentTo([$world->student['a'], $world->outsider['a'], $world->owner['b']], ContentAutoHidden::class);
});

it('uses the configured threshold and never hides an already hidden target again', function (): void {
    Notification::fake();
    $settings = app(CommunitySettings::class);
    $settings->auto_hide_threshold = 2;
    $settings->save();

    $world = $this->world;
    $comment = $world->comments['a']['discussion'];

    $this->reports->report($world->outsider['a'], $comment, ReportReason::Spam);
    $this->reports->report($world->owner['a'], $comment, ReportReason::Spam);

    expect($comment->fresh()->hidden_at)->not->toBeNull()
        ->and(moderationActivities($comment, 'auto_hidden'))->toBe(1);

    $this->reports->report($world->moderator['a'], $world->posts['a']['hidden'], ReportReason::Spam);
    $this->reports->report($world->owner['a'], $world->posts['a']['hidden'], ReportReason::Spam);

    expect(moderationActivities($world->posts['a']['hidden'], 'auto_hidden'))->toBe(0);
});

it('dismisses or actions every open report of a target, with an audit entry', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $comment = $world->comments['a']['question'];

    $this->reports->report($world->outsider['a'], $post, ReportReason::Spam);
    $this->reports->report($world->muted['a'], $post, ReportReason::Spam);
    $this->reports->report($world->outsider['a'], $comment, ReportReason::Spam);

    expect($this->reports->dismiss($world->moderator['a'], $post, 'لا مخالفة'))->toBe(2)
        ->and($this->reports->openCount($post))->toBe(0)
        ->and(ContentReport::withoutInstitutionScope()->forTarget($post)->pluck('status')->unique()->all())->toBe([ReportStatus::Dismissed])
        ->and(ContentReport::withoutInstitutionScope()->forTarget($post)->first()->resolution_note)->toBe('لا مخالفة')
        ->and(ContentReport::withoutInstitutionScope()->forTarget($post)->first()->resolved_by)->toBe($world->moderator['a']->id)
        ->and(moderationActivities($post, 'reports_dismissed'))->toBe(1);

    expect($this->reports->markActioned($world->admin['a'], $comment))->toBe(1)
        ->and(ContentReport::withoutInstitutionScope()->forTarget($comment)->first()->status)->toBe(ReportStatus::Actioned)
        ->and(moderationActivities($comment, 'reports_actioned'))->toBe(1);

    expect($this->reports->dismiss($world->moderator['a'], $post))->toBe(0)
        ->and(moderationActivities($post, 'reports_dismissed'))->toBe(1);
});

it('lets only moderators and administrators of the institution resolve reports', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    $this->reports->report($world->outsider['a'], $post, ReportReason::Spam);

    expect(fn () => $this->reports->dismiss($world->student['a'], $post))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->reports->dismiss($world->admin['b'], $post))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->reports->markActioned($world->owner['b'], $post))->toThrow(AuthorizationException::class)
        ->and($this->reports->openCount($post))->toBe(1)
        ->and($this->reports->dismiss($world->national, $post))->toBe(1);
});
