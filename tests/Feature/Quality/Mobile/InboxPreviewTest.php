<?php

use App\Models\Conversation;
use App\Support\Messaging\ConversationQuery;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Inbox preview (Phase 9 contract §7.6.5): the latest message eager load skips messages the viewer deleted for
 * themselves, falls back to the latest one they still see, and stays one query whatever the number of conversations.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->conversations = app(ConversationService::class);
    $this->messages = app(MessageService::class);
});

it('previews the latest message the member still sees', function (): void {
    $world = $this->world;
    $direct = $this->conversations->startDirect($world->shared['a'], $world->teacher['a']);
    $kept = $this->messages->send($world->teacher['a'], $direct, 'الرسالة الأولى');
    $hidden = $this->messages->send($world->teacher['a'], $direct, 'الرسالة الثانية');

    $this->messages->deleteForMe($world->shared['a'], $hidden);

    $mine = app(ConversationQuery::class)->inbox($world->shared['a'])->get()->firstWhere('id', $direct->id);
    $theirs = app(ConversationQuery::class)->inbox($world->teacher['a'])->get()->firstWhere('id', $direct->id);

    expect($mine)->toBeInstanceOf(Conversation::class)
        ->and($mine->latestMessage?->id)->toBe($kept->id)
        ->and($theirs->latestMessage?->id)->toBe($hidden->id);
});

it('keeps the inbox query count constant', function (): void {
    $world = $this->world;
    $query = app(ConversationQuery::class);

    $countQueries = function () use ($query, $world): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $query->inbox($world->shared['a'])->get()->each(fn (Conversation $conversation) => $conversation->latestMessage);
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $first = $this->conversations->startDirect($world->shared['a'], $world->teacher['a']);
    $this->messages->deleteForMe($world->shared['a'], $this->messages->send($world->teacher['a'], $first, 'أ'));
    $single = $countQueries();

    foreach ([$world->openTeacher['a'], $world->admin['a']] as $other) {
        $conversation = $this->conversations->startDirect($world->shared['a'], $other);
        $this->messages->send($other, $conversation, 'ب');
        $this->messages->deleteForMe($world->shared['a'], $this->messages->send($other, $conversation, 'ج'));
    }

    expect($query->inbox($world->shared['a'])->count())->toBe(3)
        ->and($countQueries())->toBe($single);
});
