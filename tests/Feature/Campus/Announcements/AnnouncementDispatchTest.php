<?php

use App\Enums\NotificationCategory;
use App\Models\Announcement;
use App\Notifications\Announcements\AnnouncementPublished;
use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Notifications\NotificationPreferences;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\artisan;

/*
 * Scheduled dispatch (ADR P56-I, P56-G): due announcements are sent once to exactly their audience (never the
 * author), scheduled and expired ones are skipped, urgent ones force the e-mail; the notification content.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    Notification::fake();
});

function p5DispatchAnnouncement(callable $factory): Announcement
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Announcement => $factory(Announcement::factory()->state(['notified_at' => null])));
}

it('sends a due space announcement once to its audience except the author', function (): void {
    $world = $this->world;
    $announcement = p5DispatchAnnouncement(fn ($factory) => $factory->forSpace($world->space['a'])->create(['author_id' => $world->teacher['a']->id]));

    expect(app(AnnouncementService::class)->dispatchDue())->toBe(1)
        ->and($announcement->fresh()->notified_at)->not->toBeNull()
        ->and(app(AnnouncementService::class)->dispatchDue())->toBe(0);

    Notification::assertSentTo([$world->shared['a'], $world->blocked['a']], AnnouncementPublished::class);
    Notification::assertNotSentTo([$world->teacher['a'], $world->alone['a'], $world->shared['b'], $world->admin['a']], AnnouncementPublished::class);
    Notification::assertSentTimes(AnnouncementPublished::class, 2);
});

it('skips scheduled and expired announcements and reaches every institution for a national one', function (): void {
    $world = $this->world;
    $scheduled = p5DispatchAnnouncement(fn ($factory) => $factory->scheduled()->create());
    p5DispatchAnnouncement(fn ($factory) => $factory->expired()->create());
    p5DispatchAnnouncement(fn ($factory) => $factory->national()->create());

    artisan('announcements:dispatch')->assertSuccessful();

    expect($scheduled->fresh()->notified_at)->toBeNull();
    foreach (['a', 'b'] as $key) {
        Notification::assertSentTo([$world->teacher[$key], $world->shared[$key], $world->alone[$key]], AnnouncementPublished::class);
        Notification::assertNotSentTo($world->admin[$key], AnnouncementPublished::class);
    }
    Notification::assertNotSentTo($world->partner, AnnouncementPublished::class);

    $this->travel(2)->days();
    expect(app(AnnouncementService::class)->dispatchDue())->toBe(1)
        ->and($scheduled->fresh()->notified_at)->not->toBeNull();
});

it('e-mails urgent announcements whatever the preference, others by preference', function (): void {
    $world = $this->world;
    app(NotificationPreferences::class)->set($world->shared['a'], NotificationCategory::Announcements, false);
    $world->alone['a']->forceFill(['email_verified_at' => null])->save();

    $urgent = p5DispatchAnnouncement(fn ($factory) => $factory->urgent()->create());
    $normal = p5DispatchAnnouncement(fn ($factory) => $factory->create());

    $channels = fn (Announcement $announcement, $user): array => (new AnnouncementPublished($announcement))->via($user);

    expect($channels($urgent, $world->shared['a']))->toBe(['database', 'mail'])
        ->and($channels($normal, $world->shared['a']))->toBe(['database'])
        ->and($channels($normal, $world->teacher['a']))->toBe(['database', 'mail'])
        ->and($channels($urgent, $world->alone['a']))->toBe(['database']);
});

it('builds the notification in the category with a link to the member page', function (): void {
    $world = $this->world;
    $announcement = p5DispatchAnnouncement(fn ($factory) => $factory->urgent()->create(['author_id' => $world->admin['a']->id, 'title' => 'اختبار <b>']));
    $notification = new AnnouncementPublished($announcement);

    $data = $notification->toDatabase($world->shared['a']);

    expect($data['title'])->toContain('&lt;b&gt;')
        ->and($data['viewData']['category'])->toBe('announcements')
        ->and($data['viewData']['target_uuid'])->toBe($announcement->uuid)
        ->and($data['viewData']['actor_uuid'])->toBe($world->admin['a']->uuid)
        ->and($data['actions'][0]['url'])->toContain('/student/announcements?a='.$announcement->uuid)
        ->and($notification->shouldSend($world->shared['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->admin['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->shared['b'], 'database'))->toBeFalse()
        ->and($notification->toMail($world->shared['a'])->subject)->toContain('اختبار');
});
