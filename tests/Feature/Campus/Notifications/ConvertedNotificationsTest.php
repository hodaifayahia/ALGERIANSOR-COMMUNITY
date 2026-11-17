<?php

use App\Enums\NotificationCategory;
use App\Models\ContactMessage;
use App\Models\PartnerApplication;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Community\BestAnswerChosen;
use App\Notifications\Community\ContentAutoHidden;
use App\Notifications\Community\MembershipApproved;
use App\Notifications\Community\MembershipRequested;
use App\Notifications\Community\MentionedInContent;
use App\Notifications\Community\NewCommentOnPost;
use App\Notifications\Community\NewReplyToComment;
use App\Notifications\Community\SpaceInvitationReceived;
use App\Notifications\Contracts\CategorisedNotification;
use App\Notifications\Members\MemberGraduated;
use App\Notifications\Partners\NewPartnerApplication;
use App\Notifications\PublicSite\NewContactMessage;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * The Phase 1-4 member notifications routed through the e-mail preferences (Phases 5-6 contract §9, ADR P56-G): each
 * has its category, is still stored in the database with the category, and is e-mailed only when the member wants it
 * (account e-mails stay on).
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->preferences = app(NotificationPreferences::class);
});

it('gives every converted notification its category', function (string $class, NotificationCategory $category): void {
    expect(is_subclass_of($class, CategorisedNotification::class))->toBeTrue()
        ->and(is_subclass_of($class, ShouldQueue::class))->toBeTrue()
        ->and($class::category())->toBe($category);
})->with([
    [BestAnswerChosen::class, NotificationCategory::Community],
    [ContentAutoHidden::class, NotificationCategory::Community],
    [MembershipApproved::class, NotificationCategory::Community],
    [MembershipRequested::class, NotificationCategory::Community],
    [MentionedInContent::class, NotificationCategory::Community],
    [NewCommentOnPost::class, NotificationCategory::Community],
    [NewReplyToComment::class, NotificationCategory::Community],
    [SpaceInvitationReceived::class, NotificationCategory::Community],
    [NewTeacherAwaitingApproval::class, NotificationCategory::Administration],
    [NewContactMessage::class, NotificationCategory::Administration],
    [NewPartnerApplication::class, NotificationCategory::Administration],
    [TeacherAccountApproved::class, NotificationCategory::Account],
    [TeacherAccountRejected::class, NotificationCategory::Account],
    [MemberGraduated::class, NotificationCategory::Account],
]);

it('e-mails community notifications only to members who turned them on', function (): void {
    $member = $this->world->shared['a'];
    $notification = new MembershipApproved($this->world->space['a'], $this->world->teacher['a']);

    expect($notification->via($member))->toBe(['database']);

    $this->preferences->set($member, NotificationCategory::Community, true);

    expect($notification->via($member))->toBe(['database', 'mail']);

    $member->forceFill(['email_verified_at' => null])->save();

    expect($notification->via($member))->toBe(['database']);
});

it('stores a community notification with its category and builds its e-mail twin', function (): void {
    $member = $this->world->shared['a'];
    $this->preferences->set($member, NotificationCategory::Community, true);

    $member->notifyNow(new MembershipApproved($this->world->space['a'], $this->world->teacher['a']));

    $stored = $member->notifications()->sole();

    expect($stored->data['viewData'])->toMatchArray([
        'category' => 'community',
        'actor_uuid' => $this->world->teacher['a']->uuid,
        'target_uuid' => $this->world->space['a']->uuid,
    ])->and($stored->data['actions'][0]['url'])->toContain($this->world->space['a']->uuid);

    $mail = (new MembershipApproved($this->world->space['a'], $this->world->teacher['a']))->toMail($member);

    expect($mail->actionUrl)->toContain($this->world->space['a']->uuid)
        ->and($mail->outroLines)->not->toBeEmpty();
});

it('e-mails administration notifications by default and stops when turned off', function (): void {
    $admin = $this->world->admin['a'];
    $message = ContactMessage::factory()->create();

    Notification::fake();
    $admin->notify(new NewContactMessage($message));
    Notification::assertSentTo($admin, NewContactMessage::class, fn (NewContactMessage $notification, array $channels): bool => $channels === ['database', 'mail']);

    $this->preferences->set($admin, NotificationCategory::Administration, false);

    expect((new NewContactMessage($message))->via($admin))->toBe(['database'])
        ->and((new NewPartnerApplication(PartnerApplication::factory()->create()))->via($admin))->toBe(['database'])
        ->and((new NewTeacherAwaitingApproval($this->world->teacher['a']))->via($admin))->toBe(['database']);
});

it('stores an administration notification with its category', function (): void {
    $admin = $this->world->admin['a'];

    $admin->notifyNow(new NewContactMessage(ContactMessage::factory()->create()));

    expect($admin->notifications()->sole()->data['viewData']['category'])->toBe('administration');
});

it('keeps account e-mails on and their own wording', function (): void {
    $student = $this->world->alone['a'];
    $this->preferences->set($student, NotificationCategory::Account, false);

    expect((new MemberGraduated(2026))->via($student))->toBe(['database', 'mail'])
        ->and((new MemberGraduated(2026))->toMail($student)->subject)->not->toBe((new MemberGraduated(2026))->toFilament($student)->getTitle());

    $student->notifyNow(new MemberGraduated(2026));

    expect($student->notifications()->sole()->data['viewData']['category'])->toBe('account');
});

it('still e-mails the approval and the rejection of an account that is not active yet', function (): void {
    $pending = $this->world->teacher['a'];
    $pending->forceFill(['email_verified_at' => null])->save();

    expect((new TeacherAccountApproved)->via($pending))->toBe(['database', 'mail'])
        ->and((new TeacherAccountRejected('ملف ناقص'))->via($pending))->toBe(['database', 'mail']);
});
