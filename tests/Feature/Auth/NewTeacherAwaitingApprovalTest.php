<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

/*
 * App\Notifications\Auth\NewTeacherAwaitingApproval: database (Filament bell) and mail, in each administrator's
 * own language, naming the member's institution.
 */

it('is queued and goes to the notification bell and the mailbox', function (): void {
    $teacher = User::factory()->pending()->teacher()->create();
    $notification = new NewTeacherAwaitingApproval($teacher);

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->and($notification->afterCommit)->toBeTrue()
        ->and($notification->via(createUser(Role::Admin)))->toBe(['database', 'mail']);
});

it('is delivered in the language of each administrator', function (): void {
    Notification::fake();
    $arabicAdmin = createUser(Role::Admin, ['locale' => Locale::Ar]);
    $frenchAdmin = createUser(Role::Admin, ['locale' => Locale::Fr]);
    $teacher = User::factory()->pending()->teacher()->create();

    Notification::send([$arabicAdmin, $frenchAdmin], new NewTeacherAwaitingApproval($teacher));

    Notification::assertSentTo($arabicAdmin, NewTeacherAwaitingApproval::class, fn ($notification, $channels, $notifiable, $locale): bool => $locale === 'ar');
    Notification::assertSentTo($frenchAdmin, NewTeacherAwaitingApproval::class, fn ($notification, $channels, $notifiable, $locale): bool => $locale === 'fr');
});

it('mails the teacher identity, faculty and department with a review link', function (): void {
    app()->setLocale('ar');
    $admin = createUser(Role::Admin, ['name_ar' => 'سعاد قاسمي']);
    $teacher = User::factory()->pending()->teacher()->create(['name_ar' => 'يوسف باحمد', 'email' => 'youcef.bahmed@univ-ghardaia.dz']);
    $profile = $teacher->load('profile.faculty', 'profile.department')->profile;

    $mail = (new NewTeacherAwaitingApproval($teacher))->toMail($admin);

    expect($mail->subject)->toBe('طلب انضمام جديد بانتظار موافقتك: يوسف باحمد')
        ->and($mail->greeting)->toBe('مرحبًا سعاد قاسمي،')
        ->and($mail->introLines)->toContain('سجَّل يوسف باحمد (youcef.bahmed@univ-ghardaia.dz) في المنصة بصفة «أستاذ»، وحسابه بانتظار موافقتك.')
        ->and($mail->introLines)->toContain('الجامعة: جامعة غرداية')
        ->and($mail->introLines)->toContain('الكلية: '.$profile?->faculty?->getTranslation('name', 'ar'))
        ->and($mail->introLines)->toContain('القسم: '.$profile?->department?->getTranslation('name', 'ar'))
        ->and($mail->actionText)->toBe('مراجعة الطلب')
        ->and($mail->actionUrl)->toStartWith(url('/admin'));
});

it('stores a Filament database notification with a review action', function (): void {
    app()->setLocale('fr');
    $teacher = User::factory()->pending()->teacher()->create(['name' => 'Youcef Bahmed']);

    $payload = (new NewTeacherAwaitingApproval($teacher))->toDatabase(createUser(Role::Admin));

    expect($payload)
        ->toHaveKey('format', 'filament')
        ->toHaveKey('title', 'Nouvelle demande d’inscription à valider')
        ->toHaveKey('body', 'Youcef Bahmed (« Enseignant », Université de Ghardaïa) attend la validation de son compte.')
        ->toHaveKey('status', 'warning')
        ->toHaveKey('viewData', ['member_uuid' => $teacher->uuid, 'category' => 'administration'])
        ->and($payload['actions'][0]['label'])->toBe('Examiner')
        ->and($payload['actions'][0]['url'])->toStartWith(url('/admin'));
});

it('escapes a name written as HTML, which the bell renders as sanitised HTML', function (): void {
    app()->setLocale('fr');
    $teacher = User::factory()->pending()->teacher()->create(['name' => '<img src="https://e.example/t.gif">Youcef']);

    $body = (string) (new NewTeacherAwaitingApproval($teacher))->toDatabase(createUser(Role::Admin))['body'];

    expect($body)->toStartWith('&lt;img src=&quot;https://e.example/t.gif&quot;&gt;Youcef (« Enseignant »')
        ->and((string) str($body)->sanitizeHtml())->not->toContain('<img');
});
