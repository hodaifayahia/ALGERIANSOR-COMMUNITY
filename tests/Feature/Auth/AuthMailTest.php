<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Notifications\Auth\QueuedResetPassword;
use App\Notifications\Auth\QueuedVerifyEmail;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

/*
 * Verification and password reset e-mails: queued, translated texts and the RTL-aware mail layout
 * (resources/views/vendor/mail).
 */

it('writes the verification e-mail in Arabic, right to left', function (): void {
    app()->setLocale('ar');
    $student = createUser(Role::Student, ['name_ar' => 'أمينة بن عيسى']);

    $mail = (new QueuedVerifyEmail)->toMail($student);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('أكِّد بريدك الإلكتروني على منصة المسؤولية الاجتماعية الجزائرية')
        ->and($mail->greeting)->toBe('مرحبًا أمينة بن عيسى،')
        ->and($mail->actionText)->toBe('تأكيد البريد الإلكتروني')
        ->and($mail->actionUrl)->toContain('/email/verify/'.$student->getKey().'/')
        ->and($html)->toContain('<html xmlns="http://www.w3.org/1999/xhtml" lang="ar" dir="rtl">')
        ->and($html)->toContain('<body class="rtl" dir="rtl"')
        ->and($html)->toContain('direction: rtl')
        ->and($html)->toContain('تنتهي صلاحية هذا الرابط بعد 60 دقيقة.')
        ->and($html)->toContain('جميع الحقوق محفوظة.')
        ->and($html)->not->toContain('Laravel');
});

it('writes the verification e-mail in French, left to right', function (): void {
    app()->setLocale('fr');
    $student = createUser(Role::Student, ['name' => 'Amina Benaissa', 'locale' => Locale::Fr]);

    $mail = (new QueuedVerifyEmail)->toMail($student);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Confirmez votre adresse e-mail sur Plateforme de la Responsabilité Sociale Algérienne')
        ->and($mail->greeting)->toBe('Bonjour Amina Benaissa,')
        ->and($html)->toContain('lang="fr" dir="ltr"')
        ->and($html)->toContain('direction: ltr');
});

it('sends the authentication e-mails in the language of the member', function (): void {
    Notification::fake();
    $student = createUser(Role::Student, ['locale' => Locale::Fr]);

    $student->sendEmailVerificationNotification();

    Notification::assertSentTo($student, QueuedVerifyEmail::class, fn ($notification, $channels, $notifiable, $locale): bool => $locale === 'fr');
});

it('queues the authentication e-mails once the surrounding transaction has committed', function (): void {
    Queue::fake();
    $student = createUser(Role::Student);

    $student->sendEmailVerificationNotification();
    $student->sendPasswordResetNotification('reset-token');

    Queue::assertPushed(SendQueuedNotifications::class, 2);
    Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof QueuedVerifyEmail
        && $job->afterCommit === true);
    Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof QueuedResetPassword
        && $job->afterCommit === true
        && $job->shouldBeEncrypted);

    expect(new QueuedVerifyEmail)->toBeInstanceOf(ShouldQueueAfterCommit::class)
        ->and(new QueuedResetPassword('reset-token'))->toBeInstanceOf(ShouldQueueAfterCommit::class)->toBeInstanceOf(ShouldBeEncrypted::class);
});

it('links the password reset e-mail to the reset page', function (): void {
    app()->setLocale('en');
    $student = createUser(Role::Student, ['name' => 'Amina Benaissa', 'email' => 'amina.benaissa@univ-ghardaia.dz']);

    $mail = (new QueuedResetPassword('reset-token'))->toMail($student);

    expect($mail->subject)->toBe('Reset your password on Algerian Social Responsibility Platform')
        ->and($mail->actionText)->toBe('Choose a new password')
        ->and($mail->actionUrl)->toBe(url('/reset-password/reset-token?email=amina.benaissa%40univ-ghardaia.dz'))
        ->and($mail->outroLines)->toContain('This link expires in 60 minutes.');
});
