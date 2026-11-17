<?php

use App\Enums\Locale;
use App\Enums\NewsletterIssueStatus;
use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Filament\Admin\Resources\Newsletter\Pages\CreateNewsletterIssue;
use App\Filament\Admin\Resources\Newsletter\Pages\EditNewsletterIssue;
use App\Filament\Admin\Resources\Newsletter\Pages\ViewNewsletterIssue;
use App\Jobs\SendNewsletterChunk;
use App\Mail\NewsletterIssueMail;
use App\Models\NewsletterIssue;
use App\Models\NewsletterSubscriber;
use App\Support\News\NewsException;
use App\Support\Newsletter\NewsletterSender;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Feature\Outreach\Support\OutreachWorld;

use function Pest\Laravel\get;

/*
 * Newsletter sending (Phase 8 contract §8.2, ADR P8-G): draft compose and locks, test copy to the actor, the one real
 * send to the confirmed subscribers of the issue's locale in queued chunks with atomic counts and status transitions,
 * the rate limit and the module flag; every mail carries the subscriber's signed unsubscribe link and the RFC 8058
 * headers; a subscriber deleted between chunking and sending is skipped.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    $this->sender = app(NewsletterSender::class);
});

it('composes a draft with a sanitized body and opens its send page', function (): void {
    $this->actingAs($this->world->national);

    Livewire::test(CreateNewsletterIssue::class)
        ->fillForm([
            'subject' => 'Les nouvelles du mois',
            'locale' => Locale::Fr->value,
            'body' => '<p>Bonjour<script>alert(1)</script></p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $issue = NewsletterIssue::query()->sole();

    expect($issue->status)->toBe(NewsletterIssueStatus::Draft)
        ->and($issue->locale)->toBe(Locale::Fr)
        ->and($issue->body)->toBe('<p>Bonjour</p>')
        ->and($issue->created_by)->toBe($this->world->national->id);
});

it('edits drafts only and never deletes a sent issue', function (): void {
    $this->actingAs($this->world->national);
    $draft = NewsletterIssue::factory()->create();
    $sent = NewsletterIssue::factory()->sent()->create();

    Livewire::test(EditNewsletterIssue::class, ['record' => $draft->getRouteKey()])
        ->fillForm(['subject' => 'موضوع معدَّل'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($draft->refresh()->subject)->toBe('موضوع معدَّل');

    get(NewsletterIssueResource::getUrl('edit', ['record' => $sent->uuid], panel: 'admin'))->assertForbidden();

    Livewire::test(ViewNewsletterIssue::class, ['record' => $sent->getRouteKey()])
        ->assertActionHidden('delete')
        ->assertActionHidden('sendNow')
        ->assertActionHidden('sendTest');
});

it('sends a test copy to the actor only, marked as a test and without unsubscribe headers', function (): void {
    Mail::fake();
    $this->actingAs($this->world->national);
    $issue = NewsletterIssue::factory()->create();

    Livewire::test(ViewNewsletterIssue::class, ['record' => $issue->getRouteKey()])
        ->callAction('sendTest')
        ->assertHasNoActionErrors();

    Mail::assertSentCount(1);
    Mail::assertSent(NewsletterIssueMail::class, fn (NewsletterIssueMail $mail): bool => $mail->hasTo($this->world->national->email)
        && $mail->isTest()
        && $mail->headers()->text === []);

    $mail = new NewsletterIssueMail($issue);
    $mail->assertSeeInHtml(__('newsletter.mail.test_notice', [], 'ar'))
        ->assertDontSeeInHtml(__('newsletter.mail.unsubscribe_link', [], 'ar'));

    expect($issue->refresh()->status)->toBe(NewsletterIssueStatus::Draft);
});

it('sends once to every confirmed subscriber of the locale and records the counts', function (): void {
    Mail::fake();
    config(['asr.newsletter.chunk_size' => 1]);
    $extra = NewsletterSubscriber::factory()->confirmed()->count(2)->create(['locale' => Locale::Ar]);
    NewsletterSubscriber::factory()->confirmed()->create(['locale' => Locale::En]);
    $this->actingAs($this->world->national);
    $issue = NewsletterIssue::factory()->create();

    Livewire::test(ViewNewsletterIssue::class, ['record' => $issue->getRouteKey()])
        ->mountAction('sendNow')
        ->assertMountedActionModalSee(__('newsletter.actions.send_now_confirm', ['count' => '3', 'locale' => Locale::Ar->getLabel()]))
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $expected = [$this->world->subscribers[0]->email, ...$extra->pluck('email')->all()];

    Mail::assertSentCount(3);
    foreach ($expected as $email) {
        Mail::assertSent(NewsletterIssueMail::class, fn (NewsletterIssueMail $mail): bool => $mail->hasTo($email) && ! $mail->isTest());
    }
    Mail::assertNotSent(NewsletterIssueMail::class, fn (NewsletterIssueMail $mail): bool => $mail->hasTo($this->world->subscribers[1]->email) || $mail->hasTo($this->world->subscribers[2]->email));

    $issue->refresh();

    expect($issue->status)->toBe(NewsletterIssueStatus::Sent)
        ->and($issue->recipients_count)->toBe(3)
        ->and($issue->sent_count)->toBe(3)
        ->and($issue->failed_count)->toBe(0)
        ->and($issue->batch_id)->not->toBeNull()
        ->and($issue->sent_by)->toBe($this->world->national->id)
        ->and($issue->started_at)->not->toBeNull()
        ->and($issue->finished_at)->not->toBeNull()
        ->and(Activity::query()->where('event', NewsletterSender::EVENT_SENT)->where('subject_id', $issue->id)->exists())->toBeTrue()
        ->and(fn () => $this->sender->send($this->world->national, $issue))->toThrow(AuthorizationException::class);
});

it('queues one batch of chunked jobs that tolerates failures', function (): void {
    Bus::fake();
    config(['asr.newsletter.chunk_size' => 2]);
    NewsletterSubscriber::factory()->confirmed()->count(4)->create(['locale' => Locale::Ar]);
    $issue = NewsletterIssue::factory()->create();

    $this->sender->send($this->world->national, $issue);

    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->jobs->count() === 3
        && $batch->allowsFailures()
        && $batch->jobs->every(fn (SendNewsletterChunk $job): bool => $job->issueId === $issue->id && count($job->subscriberIds) <= 2));

    expect($issue->refresh()->status)->toBe(NewsletterIssueStatus::Sending)
        ->and($issue->recipients_count)->toBe(5);
});

it('marks the issue failed when every mail failed', function (): void {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
    $issue = NewsletterIssue::factory()->create();

    $this->sender->send($this->world->national, $issue);

    $issue->refresh();

    expect($issue->status)->toBe(NewsletterIssueStatus::Failed)
        ->and($issue->sent_count)->toBe(0)
        ->and($issue->failed_count)->toBe(1)
        ->and($issue->finished_at)->not->toBeNull();
});

it('refuses a locale without confirmed subscribers and keeps the draft', function (): void {
    $issue = NewsletterIssue::factory()->locale(Locale::En)->create();

    expect(fn () => $this->sender->send($this->world->national, $issue))
        ->toThrow(NewsException::class, __('newsletter.errors.no_recipients'))
        ->and($issue->refresh()->status)->toBe(NewsletterIssueStatus::Draft);
});

it('limits sends per actor and hour', function (): void {
    Mail::fake();
    config(['asr.newsletter.sends_per_hour' => 2]);
    $issues = NewsletterIssue::factory()->count(3)->create();

    $this->sender->send($this->world->national, $issues[0]);
    $this->sender->send($this->world->national, $issues[1]);

    expect(fn () => $this->sender->send($this->world->national, $issues[2]))
        ->toThrow(NewsException::class, __('newsletter.errors.rate_limited'))
        ->and($issues[2]->refresh()->status)->toBe(NewsletterIssueStatus::Draft);
});

it('refuses to send while the newsletter module is off and to members without the permission', function (): void {
    $issue = NewsletterIssue::factory()->create();

    expect(fn () => $this->sender->send($this->world->mediaCell, $issue))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->sender->sendTest($this->world->admin['a'], $issue))->toThrow(AuthorizationException::class);

    OutreachWorld::moduleOff('newsletter');

    expect(fn () => $this->sender->send($this->world->national, $issue))->toThrow(AuthorizationException::class);

    $this->actingAs($this->world->national);
    Livewire::test(ViewNewsletterIssue::class, ['record' => $issue->getRouteKey()])
        ->assertActionHidden('sendNow')
        ->assertActionVisible('sendTest');
});

it('puts the subscriber unsubscribe link in the body and the RFC 8058 headers on the message', function (): void {
    $subscriber = $this->world->subscribers[0];
    $issue = NewsletterIssue::factory()->create();
    $mail = new NewsletterIssueMail($issue, $subscriber);

    $mail->assertSeeInHtml($subscriber->unsubscribeUrl())
        ->assertSeeInHtml(__('newsletter.mail.unsubscribe_link', [], 'ar'))
        ->assertSeeInHtml('إليكم أبرز أنشطة المنصة');

    expect($mail->headers()->text)->toBe([
        'List-Unsubscribe' => '<'.$subscriber->unsubscribeUrl().'>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ]);

    (new SendNewsletterChunk($issue->id, [$subscriber->id]))->handle();

    $message = app('mail.manager')->mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage();
    $headers = $message->getHeaders();

    expect($headers->get('List-Unsubscribe')?->getBodyAsString())->toBe('<'.$subscriber->unsubscribeUrl().'>')
        ->and($headers->get('List-Unsubscribe-Post')?->getBodyAsString())->toBe('List-Unsubscribe=One-Click')
        ->and($message->getSubject())->toBe($issue->subject);
});

it('skips a subscriber deleted between chunking and sending', function (): void {
    Mail::fake();
    [$kept, $deleted] = NewsletterSubscriber::factory()->confirmed()->count(2)->create(['locale' => Locale::Ar])->all();
    $issue = NewsletterIssue::factory()->create();
    $deleted->delete();

    (new SendNewsletterChunk($issue->id, [$kept->id, $deleted->id]))->handle();

    Mail::assertSentCount(1);
    Mail::assertSent(NewsletterIssueMail::class, fn (NewsletterIssueMail $mail): bool => $mail->hasTo($kept->email));

    expect($issue->refresh()->sent_count)->toBe(1)
        ->and($issue->failed_count)->toBe(0);
});
