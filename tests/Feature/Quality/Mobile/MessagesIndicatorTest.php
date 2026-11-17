<?php

use App\Filament\Shared\Pages\Messaging\Messages;
use App\Livewire\MessagesIndicator;
use App\Models\User;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Topbar unread-messages indicator (Phase 9 contract §7.6.3): count of conversations with unread messages, link to
 * the messages page of the panel, 30 s polling, rendered only for messaging participants of student/teacher/admin.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

function indicatorAs(string $panel, User $user): mixed
{
    Filament::setCurrentPanel($panel);
    actingAs($user);

    return Livewire::test(MessagesIndicator::class);
}

it('shows the unread conversation count with a link to the messages page and polls every 30 seconds', function (): void {
    $world = $this->world;
    $conversations = app(ConversationService::class);
    $messages = app(MessageService::class);

    $messages->send($world->teacher['a'], $conversations->startDirect($world->teacher['a'], $world->shared['a']), 'مرحبًا');

    $indicator = indicatorAs('student', $world->shared['a'])
        ->assertSeeHtml('wire:poll.30s')
        ->assertSeeHtml('href="'.e(Messages::getUrl(panel: 'student')).'"')
        ->assertSee(trans_choice('messaging.indicator.unread', 1, ['count' => 1]));

    $messages->send($world->openTeacher['a'], $conversations->startDirect($world->openTeacher['a'], $world->shared['a']), 'سؤال');

    // The per-request memo is dropped on every poll, so the new conversation is counted.
    $indicator->call('$refresh')
        ->assertSee(trans_choice('messaging.indicator.unread', 2, ['count' => 2]));
});

it('shows no badge when nothing is unread', function (): void {
    indicatorAs('teacher', $this->world->teacher['a'])
        ->assertSeeHtml('href="'.e(Messages::getUrl(panel: 'teacher')).'"')
        ->assertSee(trans_choice('messaging.indicator.unread', 0));
});

it('renders nothing for members who cannot use the messages page of the panel', function (): void {
    $world = $this->world;
    $mediaCell = User::factory()->mediaCell()->create();

    indicatorAs('partner', $world->partner)->assertDontSeeHtml('<a');
    indicatorAs('admin', $mediaCell)->assertDontSeeHtml('<a');
});

it('is registered in the topbar of the participant panels only', function (): void {
    $world = $this->world;

    actingAs($world->shared['a']);
    get(Messages::getUrl(panel: 'student'))->assertOk()->assertSee('data-test="messages-indicator"', false);

    actingAs($world->national);
    get(Messages::getUrl(panel: 'admin'))->assertOk()->assertSee('data-test="messages-indicator"', false);

    actingAs($world->partner);
    get(Filament::getPanel('partner')->getUrl())->assertOk()->assertDontSee('data-test="messages-indicator"', false);
});
