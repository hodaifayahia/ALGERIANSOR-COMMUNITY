<?php

use App\Enums\NotificationCategory;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Campus\CampusUrls;
use App\Support\Notifications\NotificationPreferences;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Notification categories and e-mail preferences (Phases 5-6 contract §9, ADR P56-G): NotificationPreferences, the
 * SendsByPreference trait and PreferenceAwareMail.
 */

final class CampusProbeNotification extends Notification implements CategorisedNotification
{
    use SendsByPreference;

    public function __construct(private readonly bool $urgent = false) {}

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Events;
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        return FilamentNotification::make()
            ->title('فعالية &amp; جديدة')
            ->body('<b>ورشة</b> يوم الخميس')
            ->viewData(['target_uuid' => 'x'])
            ->actions([Action::make('open')->label('عرض')->url('/student/events')]);
    }

    protected function forcesMail(): bool
    {
        return $this->urgent;
    }
}

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->preferences = app(NotificationPreferences::class);
});

it('uses the category defaults, keeps account e-mails locked and stores choices', function (): void {
    $student = $this->world->alone['a'];

    expect($this->preferences->all($student))->toBe([
        'announcements' => true, 'community' => false, 'events' => true,
        'volunteering' => true, 'projects' => true, 'recognition' => true, 'administration' => true, 'account' => true,
    ]);

    $this->preferences->set($student, NotificationCategory::Events, false);
    $this->preferences->set($student, NotificationCategory::Community, true);
    $this->preferences->set($student, NotificationCategory::Account, false);

    expect($this->preferences->wantsMail($student, NotificationCategory::Events))->toBeFalse()
        ->and($this->preferences->wantsMail($student, NotificationCategory::Community))->toBeTrue()
        ->and($this->preferences->wantsMail($student, NotificationCategory::Account))->toBeTrue()
        ->and($student->getConnection()->table('notification_preferences')->where('user_id', $student->id)->count())->toBe(2);
});

it('never e-mails unverified or inactive members', function (): void {
    $student = $this->world->alone['a'];
    $student->forceFill(['email_verified_at' => null])->save();

    expect($this->preferences->wantsMail($student, NotificationCategory::Account))->toBeFalse();

    $teacher = $this->world->teacher['a'];
    $teacher->delete();

    expect($this->preferences->wantsMail($teacher, NotificationCategory::Events))->toBeFalse();
});

it('delivers in-app always and by e-mail per preference, storing the category', function (): void {
    Mail::fake();
    $student = $this->world->alone['a'];

    expect((new CampusProbeNotification)->via($student))->toBe(['database', 'mail']);

    $this->preferences->set($student, NotificationCategory::Events, false);

    expect((new CampusProbeNotification)->via($student))->toBe(['database'])
        ->and((new CampusProbeNotification(urgent: true))->via($student))->toBe(['database', 'mail']);

    $data = (new CampusProbeNotification)->toDatabase($student);

    expect($data['viewData'])->toBe(['target_uuid' => 'x', 'category' => 'events'])
        ->and($data['title'])->toBe('فعالية &amp; جديدة')
        ->and($data['format'])->toBe('filament');

    $student->notifyNow(new CampusProbeNotification);

    expect($student->notifications()->sole()->data['viewData']['category'])->toBe('events');
});

it('turns the in-app notification into a plain e-mail with the action and the settings footer', function (): void {
    $student = $this->world->alone['a'];
    $mail = (new CampusProbeNotification)->toMail($student);

    expect($mail->subject)->toBe('فعالية & جديدة')
        ->and($mail->introLines)->toContain('ورشة يوم الخميس')
        ->and($mail->actionText)->toBe('عرض')
        ->and($mail->actionUrl)->toBe(url('/student/events'))
        ->and($mail->outroLines)->toBe([__('notifications.mail.footer', ['url' => app(CampusUrls::class)->notificationCenter($student)])]);
});

it('builds panel-aware campus links', function (): void {
    $world = $this->world;
    $urls = app(CampusUrls::class);

    expect($urls->notificationCenter($world->alone['a']))->toEndWith('/student/notifications')
        ->and($urls->notificationCenter($world->partner))->toEndWith('/partner/notifications')
        ->and($urls->event($world->event['a'], $world->teacher['a']))->toEndWith('/teacher/events/'.$world->event['a']->uuid)
        ->and($urls->initiative($world->initiative['a'], $world->alone['a']))->toEndWith('/student/volunteering/'.$world->initiative['a']->uuid)
        ->and($urls->initiative($world->initiative['a'], $world->admin['a']))->toEndWith('/admin/manage/initiatives/'.$world->initiative['a']->uuid.'/edit')
        ->and($urls->event($world->event['a'], $world->partner))->toBeNull();
});

it('lets members of every panel reach the notification pages from the user menu', function (): void {
    $this->actingAs($this->world->partner)
        ->get('/partner/notifications')->assertOk();
    $this->actingAs($this->world->teacher['a'])
        ->get('/teacher/notifications/settings')->assertOk();
});
