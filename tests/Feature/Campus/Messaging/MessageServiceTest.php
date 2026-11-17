<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\ContentReport;
use App\Models\Conversation;
use App\Models\Message;
use App\Settings\MessagingSettings;
use App\Support\Messaging\ConversationQuery;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingEraser;
use App\Support\Messaging\MessagingException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Messages (Phases 5-6 contract §6, §7, §10, ADR P56-E/F): sending text and private attachments, the edit window,
 * delete for me / for everyone, reports, administrative removal, the attachment route, rate limits and the eraser.
 */

function messagingPdf(string $name = 'دليل.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF");
}

beforeEach(function (): void {
    Storage::fake('local');
    $this->world = CampusWorld::create();
    $this->messages = app(MessageService::class);
    $this->direct = app(ConversationService::class)->startDirect($this->world->shared['a'], $this->world->teacher['a']);
});

it('sends text, touches the conversation and keeps the sender read', function (): void {
    $world = $this->world;
    $message = $this->messages->send($world->shared['a'], $this->direct, "  سطر أول\r\nسطر ثانٍ <b>  ");

    expect($message->body)->toBe("سطر أول\nسطر ثانٍ <b>")
        ->and($message->institution_id)->toBe($world->a->id)
        ->and($message->safeBody())->toBe("سطر أول<br>\nسطر ثانٍ &lt;b&gt;")
        ->and($this->direct->refresh()->last_message_at)->not->toBeNull()
        ->and(app(ConversationQuery::class)->unreadCount($world->shared['a'], $this->direct))->toBe(0)
        ->and(app(ConversationQuery::class)->unreadCount($world->teacher['a'], $this->direct))->toBe(1);

    expect(fn () => $this->messages->send($world->shared['a'], $this->direct, '   '))->toThrow(MessagingException::class, __('messaging.errors.empty'))
        ->and(fn () => $this->messages->send($world->shared['a'], $this->direct, str_repeat('ب', 4001)))->toThrow(MessagingException::class)
        ->and(fn () => $this->messages->send($world->alone['a'], $this->direct, 'دخيل'))->toThrow(AuthorizationException::class);
});

it('stores attachments privately and checks their type, number and size setting', function (): void {
    $world = $this->world;
    $message = $this->messages->send($world->shared['a'], $this->direct, null, [messagingPdf()]);
    $media = $message->getFirstMedia(Message::ATTACHMENTS_COLLECTION);

    expect($media->disk)->toBe('local')
        ->and($media->mime_type)->toBe('application/pdf');

    expect(fn () => $this->messages->send($world->shared['a'], $this->direct, null, [UploadedFile::fake()->createWithContent('script.html', '<script></script>')]))
        ->toThrow(MessagingException::class)
        ->and(fn () => $this->messages->send($world->shared['a'], $this->direct, null, array_map(fn (int $i) => messagingPdf("f{$i}.pdf"), range(1, 5))))
        ->toThrow(MessagingException::class, __('messaging.errors.too_many_files', ['count' => 4]));

    $settings = app(MessagingSettings::class);
    $settings->attachment_max_kb = 512;
    $settings->save();

    $large = UploadedFile::fake()->createWithContent('large.pdf', "%PDF-1.4\n".str_repeat('0', 600 * 1024));

    expect(fn () => $this->messages->send($world->shared['a'], $this->direct, null, [$large]))
        ->toThrow(MessagingException::class, __('messaging.errors.invalid_file_size', ['kb' => 512]))
        ->and(Message::withoutInstitutionScope()->count())->toBe(1);
});

it('lets the sender edit within the window only', function (): void {
    $world = $this->world;
    $message = $this->messages->send($world->shared['a'], $this->direct, 'نص');

    $this->messages->edit($world->shared['a'], $message, 'نص معدّل');
    expect($message->refresh()->body)->toBe('نص معدّل')
        ->and($message->edited_at)->not->toBeNull()
        ->and(fn () => $this->messages->edit($world->teacher['a'], $message, 'تزوير'))->toThrow(AuthorizationException::class);

    $this->travel(16)->minutes();

    expect(fn () => $this->messages->edit($world->shared['a'], $message, 'متأخر'))->toThrow(AuthorizationException::class);
});

it('deletes for me and for everyone', function (): void {
    $world = $this->world;
    $query = app(ConversationQuery::class);
    $mine = $this->messages->send($world->shared['a'], $this->direct, 'رسالة مع مرفق', [messagingPdf()]);
    $theirs = $this->messages->send($world->teacher['a'], $this->direct, 'رد');

    $this->messages->deleteForMe($world->shared['a'], $theirs);

    expect($query->thread($world->shared['a'], $this->direct)->pluck('id')->all())->toBe([$mine->id])
        ->and($query->thread($world->teacher['a'], $this->direct))->toHaveCount(2);

    expect(fn () => $this->messages->deleteForEveryone($world->teacher['a'], $mine))->toThrow(AuthorizationException::class);

    $this->messages->deleteForEveryone($world->shared['a'], $mine);
    $mine = Message::withoutInstitutionScope()->withTrashed()->findOrFail($mine->id);

    expect($mine->trashed())->toBeTrue()
        ->and($mine->body)->toBeNull()
        ->and($mine->getMedia(Message::ATTACHMENTS_COLLECTION))->toHaveCount(0)
        ->and($mine->safeBody())->toBe(e(__('messaging.deleted_message')))
        ->and($query->thread($world->teacher['a'], $this->direct)->first()->id)->toBe($mine->id);
});

it('files message reports in the Phase 4 queue once per member', function (): void {
    $world = $this->world;
    $message = $this->messages->send($world->teacher['a'], $this->direct, 'رسالة مسيئة');

    $report = $this->messages->report($world->shared['a'], $message, ReportReason::Harassment, 'تفاصيل');

    expect($report->reportable_type)->toBe($message->getMorphClass())
        ->and($report->reportable_id)->toBe($message->id)
        ->and($report->institution_id)->toBe($world->a->id)
        ->and($report->status)->toBe(ReportStatus::Open)
        ->and(fn () => $this->messages->report($world->shared['a'], $message, ReportReason::Spam))->toThrow(MessagingException::class, __('messaging.errors.already_reported'))
        ->and(fn () => $this->messages->report($world->teacher['a'], $message, ReportReason::Spam))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->messages->report($world->alone['a'], $message, ReportReason::Spam))->toThrow(AuthorizationException::class);
});

it('lets administrators of the institution remove a reported message or dismiss its reports', function (): void {
    $world = $this->world;
    $kept = $this->messages->send($world->teacher['a'], $this->direct, 'رسالة عادية');
    $removed = $this->messages->send($world->teacher['a'], $this->direct, 'رسالة مسيئة');
    $this->messages->report($world->shared['a'], $kept, ReportReason::Spam);
    $this->messages->report($world->shared['a'], $removed, ReportReason::Hate);

    expect(fn () => $this->messages->adminRemove($world->admin['b'], $removed))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->messages->adminRemove($world->teacher['a'], $removed))->toThrow(AuthorizationException::class);

    $this->messages->adminRemove($world->admin['a'], $removed, 'مخالفة');
    $this->messages->dismissReports($world->admin['a'], $kept);

    $reports = ContentReport::withoutInstitutionScope()->get()->keyBy('reportable_id');

    expect(Message::withoutInstitutionScope()->withTrashed()->find($removed->id)->trashed())->toBeTrue()
        ->and($reports[$removed->id]->status)->toBe(ReportStatus::Actioned)
        ->and($reports[$removed->id]->resolution_note)->toBe('مخالفة')
        ->and($reports[$kept->id]->status)->toBe(ReportStatus::Dismissed)
        ->and($kept->refresh()->trashed())->toBeFalse();
});

it('rate-limits messages and reports', function (): void {
    $world = $this->world;
    config(['asr.messaging.limits.messages_per_minute' => 2]);
    RateLimiter::clear('messaging:messages:'.$world->shared['a']->id);

    $this->messages->send($world->shared['a'], $this->direct, 'واحد');
    $this->messages->send($world->shared['a'], $this->direct, 'اثنان');

    expect(fn () => $this->messages->send($world->shared['a'], $this->direct, 'ثلاثة'))->toThrow(MessagingException::class);
});

it('serves attachments to participants only', function (): void {
    $world = $this->world;
    $message = $this->messages->send($world->teacher['a'], $this->direct, null, [messagingPdf()]);
    $url = route('messaging.files.show', $message->getFirstMedia(Message::ATTACHMENTS_COLLECTION)->uuid);

    actingAs($world->shared['a']);
    get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    foreach ([$world->alone['a'], $world->admin['a'], $world->teacher['b'], $world->national] as $outsider) {
        actingAs($outsider);
        get($url)->assertNotFound();
    }

    $this->messages->deleteForMe($world->shared['a'], $message);
    actingAs($world->shared['a']);
    get($url)->assertNotFound();

    actingAs($world->teacher['a']);
    get($url)->assertOk();
    get(route('messaging.files.show', 'not-a-uuid'))->assertNotFound();

    auth()->logout();
    get($url)->assertRedirect();
});

it('erases and exports a member’s messaging data', function (): void {
    $world = $this->world;
    $group = app(ConversationService::class)->createGroup($world->teacher['a'], 'فريق', [$world->shared['a'], $world->alone['a']]);
    $own = $this->messages->send($world->shared['a'], $this->direct, 'نصي', [messagingPdf()]);
    $this->messages->send($world->shared['a'], $group, 'في المجموعة');
    $reply = $this->messages->send($world->teacher['a'], $this->direct, 'رد');
    $this->messages->report($world->teacher['a'], $own, ReportReason::Spam);
    $this->messages->report($world->shared['a'], $reply, ReportReason::Spam);
    $mediaPath = $own->getFirstMedia(Message::ATTACHMENTS_COLLECTION)->getPath();

    $export = app(MessagingEraser::class)->exportMember($world->shared['a']);

    expect($export['conversations'])->toBe(2)
        ->and(collect($export['messages'])->pluck('body')->all())->toBe(['نصي', 'في المجموعة'])
        ->and($export['messages'][0]['attachments'])->toBe(1)
        ->and(file_exists($mediaPath))->toBeTrue();

    app(MessagingEraser::class)->eraseMember($world->shared['a']);

    expect(Message::withoutInstitutionScope()->withTrashed()->where('user_id', $world->shared['a']->id)->count())->toBe(0)
        ->and(file_exists($mediaPath))->toBeFalse()
        ->and(ContentReport::withoutInstitutionScope()->count())->toBe(0)
        ->and(Conversation::withoutInstitutionScope()->whereKey($this->direct->id)->exists())->toBeTrue()
        ->and(Message::withoutInstitutionScope()->whereKey($reply->id)->exists())->toBeTrue()
        ->and($this->direct->participants()->where('user_id', $world->shared['a']->id)->exists())->toBeFalse();
});
