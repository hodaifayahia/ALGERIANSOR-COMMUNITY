<?php

use App\Enums\ReportReason;
use App\Filament\Admin\Pages\Settings\ManageMessagingSettings;
use App\Filament\Admin\Resources\ContentReports\Pages\ListContentReports;
use App\Filament\Admin\Resources\ContentReports\Pages\ViewContentReport;
use App\Filament\Shared\Pages\Messaging\Messages;
use App\Models\ContentReport;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Settings\MessagingSettings;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingAccess;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The messages page (Phases 5-6 contract §8.1), the message branch of the reports queue (ADR P56-E) and the messaging
 * settings page (§8.2). Livewire arguments are never trusted.
 */

beforeEach(function (): void {
    Storage::fake('local');
    $this->world = CampusWorld::create();
});

function messagesAs(string $panel, User $member, array $query = [])
{
    Filament::setCurrentPanel($panel);
    actingAs($member);
    app(MessagingAccess::class)->forget();

    return Livewire::withQueryParams($query)->test(Messages::class);
}

it('starts a 1:1 conversation from the page and opens it', function (): void {
    $world = $this->world;

    messagesAs('student', $world->shared['a'])
        ->callAction('newConversation', data: ['type' => 'direct', 'members' => [$world->teacher['a']->uuid]])
        ->assertHasNoActionErrors();

    $conversation = Conversation::query()->where('direct_key', Conversation::directKey($world->shared['a'], $world->teacher['a']))->firstOrFail();

    messagesAs('student', $world->shared['a'], ['c' => $conversation->uuid])
        ->assertSet('c', $conversation->uuid)
        ->assertSeeText($world->teacher['a']->display_name);
});

it('refuses members outside the rules in the picker', function (): void {
    $world = $this->world;

    messagesAs('student', $world->alone['a'])
        ->callAction('newConversation', data: ['type' => 'direct', 'members' => [$world->teacher['a']->uuid]])
        ->assertHasActionErrors();

    messagesAs('student', $world->alone['a'])
        ->callAction('newConversation', data: ['type' => 'direct', 'members' => [$world->teacher['b']->uuid]])
        ->assertHasActionErrors();

    expect(Conversation::withoutInstitutionScope()->count())->toBe(0);
});

it('creates a group from the page', function (): void {
    $world = $this->world;

    messagesAs('teacher', $world->teacher['a'])
        ->callAction('newConversation', data: [
            'type' => 'group',
            'title' => 'فريق حملة التشجير',
            'members' => [$world->shared['a']->uuid, $world->alone['a']->uuid],
        ])
        ->assertHasNoActionErrors();

    $group = Conversation::query()->where('title', 'فريق حملة التشجير')->firstOrFail();

    expect($group->activeParticipants()->count())->toBe(3);
});

it('sends, lists and marks messages read in the thread', function (): void {
    $world = $this->world;
    $conversation = app(ConversationService::class)->startDirect($world->teacher['a'], $world->shared['a']);
    app(MessageService::class)->send($world->teacher['a'], $conversation, 'مرحبًا بك');

    expect(Messages::getNavigationBadge())->toBeNull();

    actingAs($world->shared['a']);
    Filament::setCurrentPanel('student');
    request()->attributes->remove('asr.messaging.unread_conversations.'.$world->shared['a']->id);
    expect(Messages::getNavigationBadge())->toBe('1');

    messagesAs('student', $world->shared['a'], ['c' => $conversation->uuid])
        ->assertSeeText('مرحبًا بك')
        ->fillForm(['body' => 'شكرًا أستاذ', 'files' => [UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")]], 'composerForm')
        ->call('send')
        ->assertHasNoFormErrors([], 'composerForm')
        ->assertSeeText('شكرًا أستاذ');

    $sent = Message::query()->where('body', 'شكرًا أستاذ')->firstOrFail();

    expect($sent->getMedia(Message::ATTACHMENTS_COLLECTION))->toHaveCount(1)
        ->and($conversation->participantFor($world->shared['a'])->last_read_message_id)->toBe($sent->id);
});

it('ignores a conversation the member does not take part in', function (): void {
    $world = $this->world;
    $conversation = app(ConversationService::class)->startDirect($world->teacher['a'], $world->shared['a']);
    $other = app(ConversationService::class)->startDirect($world->teacher['b'], $world->shared['b']);

    messagesAs('student', $world->alone['a'], ['c' => $conversation->uuid])->assertSet('c', '');
    messagesAs('student', $world->shared['a'], ['c' => $other->uuid])->assertSet('c', '');

    messagesAs('student', $world->alone['a'])
        ->call('openConversation', $conversation->uuid)
        ->assertSet('c', '')
        ->call('send')
        ->assertNotified(__('messaging.errors.not_found'));
});

it('runs the per-message actions on the member’s own messages only', function (): void {
    $world = $this->world;
    $conversation = app(ConversationService::class)->startDirect($world->teacher['a'], $world->shared['a']);
    $mine = app(MessageService::class)->send($world->shared['a'], $conversation, 'رسالتي');
    $theirs = app(MessageService::class)->send($world->teacher['a'], $conversation, 'رسالته');

    messagesAs('student', $world->shared['a'], ['c' => $conversation->uuid])
        ->assertActionVisible(TestAction::make('editMessage')->arguments(['message' => $mine->uuid]))
        ->assertActionHidden(TestAction::make('editMessage')->arguments(['message' => $theirs->uuid]))
        ->assertActionHidden(TestAction::make('reportMessage')->arguments(['message' => $mine->uuid]))
        ->callAction(TestAction::make('editMessage')->arguments(['message' => $mine->uuid]), data: ['body' => 'رسالتي بعد التعديل'])
        ->assertNotified(__('messaging.notifications.edited'))
        ->callAction(TestAction::make('reportMessage')->arguments(['message' => $theirs->uuid]), data: ['reason' => ReportReason::Harassment->value])
        ->assertNotified(__('messaging.notifications.reported'))
        ->callAction(TestAction::make('deleteForEveryone')->arguments(['message' => $mine->uuid]))
        ->assertSeeText(__('messaging.deleted_message'))
        ->assertSeeHtml('message-'.$theirs->uuid)
        ->callAction(TestAction::make('deleteForMe')->arguments(['message' => $theirs->uuid]))
        ->assertDontSeeHtml('message-'.$theirs->uuid);

    expect($mine->refresh()->trashed())->toBeTrue()
        ->and(ContentReport::query()->where('reportable_id', $theirs->id)->exists())->toBeTrue();

    // A forged argument (someone else's conversation) is refused.
    $foreign = app(ConversationService::class)->startDirect($world->teacher['a'], $world->openTeacher['a']);
    $foreignMessage = app(MessageService::class)->send($world->openTeacher['a'], $foreign, 'خاصة');

    messagesAs('student', $world->shared['a'], ['c' => $conversation->uuid])
        ->assertActionHidden(TestAction::make('reportMessage')->arguments(['message' => $foreignMessage->uuid]));
});

it('blocks and leaves from the conversation menu', function (): void {
    $world = $this->world;
    $direct = app(ConversationService::class)->startDirect($world->shared['a'], $world->openTeacher['a']);
    $group = app(ConversationService::class)->createGroup($world->teacher['a'], 'فريق', [$world->shared['a']]);

    messagesAs('student', $world->shared['a'], ['c' => $direct->uuid])
        ->callAction('blockMember')
        ->assertNotified(__('messaging.notifications.blocked'))
        ->assertSeeText(__('messaging.thread.cannot_send'))
        ->assertActionHidden('blockMember')
        ->callAction('unblockMember')
        ->assertDontSeeText(__('messaging.thread.cannot_send'));

    messagesAs('student', $world->shared['a'], ['c' => $group->uuid])
        ->assertActionHidden('renameConversation')
        ->assertActionHidden('blockMember')
        ->callAction('clearConversation')
        ->callAction('leaveConversation')
        ->assertSet('c', '');

    messagesAs('teacher', $world->teacher['a'], ['c' => $group->uuid])
        ->callAction('renameConversation', data: ['title' => 'فريق جديد'])
        ->callAction('addParticipants', data: ['members' => [$world->alone['a']->uuid]])
        ->assertNotified(__('messaging.notifications.added', ['count' => 1]))
        ->callAction(TestAction::make('removeParticipant')->arguments(['user' => $world->alone['a']->uuid]))
        ->assertNotified(__('messaging.notifications.removed'));

    expect($group->refresh()->title)->toBe('فريق جديد')
        ->and($group->activeParticipants()->count())->toBe(1);
});

it('keeps the inbox query count flat', function (): void {
    $world = $this->world;

    foreach ([$world->teacher['a'], $world->openTeacher['a'], $world->blocked['a'], $world->admin['a']] as $other) {
        $conversation = app(ConversationService::class)->startDirect($world->shared['a'], $other);
        app(MessageService::class)->send($other, $conversation, 'مرحبًا');
    }

    $page = messagesAs('student', $world->shared['a']);

    DB::enableQueryLog();
    $page->call('$refresh');
    $few = count(DB::getQueryLog());

    foreach ([$world->alone['a']] as $other) {
        app(ConversationService::class)->createGroup($world->teacher['a'], 'فريق '.$other->id, [$world->shared['a'], $other]);
    }

    DB::flushQueryLog();
    $page->call('$refresh');

    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual($few);
});

it('serves the page in the student, teacher and admin panels only', function (): void {
    $world = $this->world;

    actingAs($world->shared['a']);
    get(Messages::getUrl(panel: 'student'))->assertOk()->assertSeeText(__('messaging.thread.none_heading'));

    actingAs($world->admin['a']);
    get(Messages::getUrl(panel: 'admin'))->assertOk();

    actingAs($world->partner);
    get('/partner/messages')->assertForbidden();

    actingAs($world->teacher['a']);
    get('/admin/messages')->assertRedirect();
});

it('puts message reports in the institution’s queue with dismiss and remove', function (): void {
    $world = $this->world;
    $conversation = app(ConversationService::class)->startDirect($world->teacher['a'], $world->shared['a']);
    $message = app(MessageService::class)->send($world->teacher['a'], $conversation, 'رسالة مسيئة');
    $other = app(MessageService::class)->send($world->teacher['a'], $conversation, 'رسالة عادية');
    $report = app(MessageService::class)->report($world->shared['a'], $message, ReportReason::Hate);
    $second = app(MessageService::class)->report($world->shared['a'], $other, ReportReason::Spam);

    Filament::setCurrentPanel('admin');
    actingAs($world->admin['a']);

    Livewire::test(ListContentReports::class)
        ->assertCanSeeTableRecords([$report, $second])
        ->assertTableColumnStateSet('excerpt', 'رسالة مسيئة', $report)
        ->assertActionHidden(TestAction::make('hide')->table($report))
        ->assertActionVisible(TestAction::make('removeMessage')->table($report))
        ->callAction(TestAction::make('removeMessage')->table($report), data: ['note' => 'مخالفة'])
        ->assertNotified(__('moderation.admin.notifications.removed'))
        ->callAction(TestAction::make('dismissMessage')->table($second))
        ->assertNotified(__('moderation.admin.notifications.dismissed'))
        ->filterTable('target_type', 'message');

    expect(Message::withoutInstitutionScope()->withTrashed()->find($message->id)->trashed())->toBeTrue()
        ->and($other->refresh()->trashed())->toBeFalse();

    Livewire::test(ViewContentReport::class, ['record' => $report->getRouteKey()])
        ->assertOk()
        ->assertSeeText($world->teacher['a']->display_name)
        ->assertSeeText(__('moderation.admin.states.removed'));

    actingAs($world->admin['b']);
    Livewire::test(ListContentReports::class)->assertCanNotSeeTableRecords([$report, $second]);
});

it('opens the messaging settings to national administrators only', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    get(ManageMessagingSettings::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($world->national);
    get(ManageMessagingSettings::getUrl(panel: 'admin'))->assertOk();

    Filament::setCurrentPanel('admin');
    Livewire::test(ManageMessagingSettings::class)
        ->fillForm(['attachment_max_kb' => 100])
        ->call('save')
        ->assertHasFormErrors(['attachment_max_kb'])
        ->fillForm(['attachment_max_kb' => 2048, 'students_can_message_students' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(MessagingSettings::attachmentMaxKb())->toBe(2048)
        ->and(MessagingSettings::studentsCanMessageStudents())->toBeFalse()
        ->and(app(MessagingAccess::class)->canStartWith($world->shared['a'], $world->blocked['a']))->toBeFalse();
});
