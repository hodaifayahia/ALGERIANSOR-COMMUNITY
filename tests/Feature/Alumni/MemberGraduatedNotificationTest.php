<?php

use App\Enums\Role;
use App\Notifications\Members\MemberGraduated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\App;

/*
 * The graduation notification (App\Notifications\Members\MemberGraduated).
 */

it('is queued after the commit, by database and mail', function (): void {
    $notification = new MemberGraduated(2026);
    $member = createUser(Role::Student);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->afterCommit)->toBeTrue()
        ->and($notification->via($member))->toBe(['database', 'mail']);
});

it('tells the member about the class, the kept history and the hub, in the member’s language', function (string $locale): void {
    $member = createUser(Role::Student, ['locale' => $locale, 'name' => 'Amina Benaissa', 'name_ar' => 'أمينة بن عيسى']);
    App::setLocale($locale);

    $mail = (new MemberGraduated(2026))->toMail($member);
    $text = implode("\n", [...$mail->introLines, ...$mail->outroLines]);

    expect($mail->subject)->toBe(__('alumni.notifications.graduated.subject', ['app' => __('asr.short_name')]))
        ->and($mail->greeting)->toBe(__('alumni.notifications.greeting', ['name' => $member->display_name]))
        ->and($text)->toContain(__('alumni.notifications.graduated.line', ['year' => 2026]))
        ->and($text)->toContain(__('alumni.notifications.graduated.history'))
        ->and($text)->toContain(__('alumni.notifications.graduated.later'))
        ->and($mail->actionUrl)->toBe($member->homeUrl())
        ->and($mail->actionText)->toBe(__('alumni.notifications.graduated.action'));
})->with(['ar', 'fr', 'en']);

it('stores a panel notification that links to the hub', function (): void {
    $member = createUser(Role::Student);

    $message = (new MemberGraduated(2025))->toDatabase($member);

    expect($message['title'])->toBe(__('alumni.notifications.graduated.title'))
        ->and($message['body'])->toBe(__('alumni.notifications.graduated.body', ['year' => 2025]))
        ->and($message['actions'][0]['url'])->toBe($member->homeUrl());
});
