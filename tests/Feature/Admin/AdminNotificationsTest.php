<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\DatabaseNotification;

/*
 * Account decision notifications: queued, sent to the panel and by mail, in the member's language.
 */

it('is queued and sent to the panel and by mail', function (string $notification): void {
    $instance = $notification === TeacherAccountRejected::class ? new TeacherAccountRejected('سبب') : new TeacherAccountApproved;

    expect($instance)->toBeInstanceOf(ShouldQueue::class)
        ->and($instance->via(createUser(Role::Teacher)))->toBe(['database', 'mail']);
})->with([TeacherAccountApproved::class, TeacherAccountRejected::class]);

it('writes the panel notification in the member language', function (Locale $locale): void {
    $teacher = createUser(Role::Teacher, ['locale' => $locale]);

    $teacher->notifyNow(new TeacherAccountApproved);

    /** @var DatabaseNotification $notification */
    $notification = $teacher->notifications()->sole();

    expect($notification->data['title'])->toBe(__('admin.notifications.account_approved.title', [], $locale->value))
        ->and($notification->data['body'])->toBe(__('admin.notifications.account_approved.body', [], $locale->value));
})->with([
    'Arabic' => [Locale::Ar],
    'French' => [Locale::Fr],
    'English' => [Locale::En],
]);

it('includes the reason in the rejection, in the member language', function (): void {
    $teacher = User::factory()->teacher()->rejected()->create(['locale' => Locale::Fr]);

    $teacher->notifyNow(new TeacherAccountRejected('Dossier incomplet.'));

    $notification = $teacher->notifications()->sole();

    expect($notification->data['title'])->toBe(__('admin.notifications.account_rejected.title', [], 'fr'))
        ->and($notification->data['body'])->toContain('Dossier incomplet.');
});

it('builds localized mails with the right call to action', function (): void {
    app()->setLocale('en');
    $teacher = createUser(Role::Teacher, ['name' => 'Samir Belkacem', 'locale' => Locale::En]);

    $approved = (new TeacherAccountApproved)->toMail($teacher);
    $rejected = (new TeacherAccountRejected('Incomplete file.'))->toMail($teacher);

    expect($approved->subject)->toBe(__('admin.notifications.account_approved.subject', ['app' => __('asr.short_name')]))
        ->and($approved->greeting)->toBe('Hello Samir Belkacem,')
        ->and($approved->actionUrl)->toBe($teacher->homeUrl())
        ->and($rejected->introLines)->toContain('Reason: Incomplete file.');
});
