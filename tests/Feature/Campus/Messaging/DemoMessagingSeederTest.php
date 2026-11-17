<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\ConversationQuery;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoMessagingSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/*
 * Arabic demo messaging (Phases 5-6 contract §12): a 1:1 conversation and a group with unread messages for student@,
 * one PDF, one edited and one deleted message, teacher@'s open inbox; idempotent and silent.
 */

it('seeds the demo conversations once and without notifications', function (): void {
    Notification::fake();
    Storage::fake('local');

    $this->seed(DatabaseSeeder::class);
    $this->seed(DemoMessagingSeeder::class);

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->firstOrFail();
        $teacher = User::query()->with('profile')->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->firstOrFail();
        $direct = Conversation::query()->where('direct_key', Conversation::directKey($student, $teacher))->firstOrFail();
        $group = Conversation::query()->where('title', DemoMessagingSeeder::GROUP_TITLE)->firstOrFail();

        expect(Conversation::query()->count())->toBe(2)
            ->and($direct->messages()->count())->toBe(8)
            ->and($group->messages()->withTrashed()->count())->toBe(12)
            ->and($group->messages()->onlyTrashed()->count())->toBe(1)
            ->and($group->messages()->whereNotNull('edited_at')->count())->toBe(1)
            ->and($group->activeParticipants()->count())->toBe(5)
            ->and(Message::query()->get()->sum(fn (Message $message): int => $message->getMedia(Message::ATTACHMENTS_COLLECTION)->count()))->toBe(1)
            ->and(app(ConversationQuery::class)->unreadConversationCount($student))->toBe(2)
            ->and($teacher->profile->open_inbox)->toBeTrue();
    });

    Notification::assertNothingSent();
});
