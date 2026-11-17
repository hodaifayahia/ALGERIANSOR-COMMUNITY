<?php

use App\Enums\NotificationCategory;
use App\Filament\Shared\Pages\Notifications\NotificationSettings;
use App\Models\NotificationPreference;
use App\Support\Messaging\MessagingAccess;
use App\Support\Notifications\NotificationPreferences;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;

/*
 * Notification settings (Phases 5-6 contract §8.1, ADR P56-G): e-mail per category, the locked account category and
 * the teachers' open inbox.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

it('opens for the members of every panel', function (string $member, string $panel): void {
    $user = $member === 'partner' ? $this->world->partner : $this->world->{$member}['a'];

    actingAs($user)->get(NotificationSettings::getUrl(panel: $panel))->assertOk();
})->with([
    'student' => ['alone', 'student'],
    'teacher' => ['teacher', 'teacher'],
    'admin' => ['admin', 'admin'],
    'partner' => ['partner', 'partner'],
]);

it('starts from the category defaults and saves the member choices', function (): void {
    $student = $this->world->alone['a'];
    actingAs($student);
    Filament::setCurrentPanel('student');

    Livewire::test(NotificationSettings::class)
        ->assertSet('data.mail', [
            'announcements' => true, 'community' => false, 'events' => true,
            'volunteering' => true, 'projects' => true, 'recognition' => true, 'administration' => true, 'account' => true,
        ])
        ->assertFormFieldDisabled('mail.account')
        ->assertFormFieldEnabled('mail.community')
        ->set('data.mail.community', true)
        ->set('data.mail.events', false)
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('notifications.settings.saved'));

    $preferences = app(NotificationPreferences::class);

    expect($preferences->wantsMail($student, NotificationCategory::Community))->toBeTrue()
        ->and($preferences->wantsMail($student, NotificationCategory::Events))->toBeFalse()
        ->and($preferences->wantsMail($student, NotificationCategory::Announcements))->toBeTrue()
        ->and(NotificationPreference::query()->where('user_id', $student->id)->where('category', 'account')->exists())->toBeFalse();
});

it('keeps account e-mails on whatever the submitted state', function (): void {
    $student = $this->world->alone['a'];
    actingAs($student);
    Filament::setCurrentPanel('student');

    Livewire::test(NotificationSettings::class)
        ->set('data.mail.account', false)
        ->call('save')
        ->assertSet('data.mail.account', true);

    expect(app(NotificationPreferences::class)->wantsMail($student, NotificationCategory::Account))->toBeTrue()
        ->and(NotificationPreference::query()->where('user_id', $student->id)->where('category', 'account')->exists())->toBeFalse();
});

it('lets teachers open their inbox to students', function (): void {
    $teacher = $this->world->teacher['a'];
    actingAs($teacher);
    Filament::setCurrentPanel('teacher');

    $access = app(MessagingAccess::class);
    expect($access->canStartWith($this->world->alone['a'], $teacher))->toBeFalse();

    Livewire::test(NotificationSettings::class)
        ->assertSee(__('notifications.settings.messaging.open_inbox'))
        ->assertSet('data.open_inbox', false)
        ->set('data.open_inbox', true)
        ->call('save');

    expect($teacher->profile()->value('open_inbox'))->toBeTruthy()
        ->and(app(MessagingAccess::class)->canStartWith($this->world->alone['a'], $teacher->fresh()))->toBeTrue();

    Livewire::test(NotificationSettings::class)
        ->assertSet('data.open_inbox', true)
        ->set('data.open_inbox', false)
        ->call('save');

    expect($teacher->profile()->value('open_inbox'))->toBeFalsy();
});

it('offers the open inbox to teachers only', function (): void {
    $student = $this->world->alone['a'];
    actingAs($student);
    Filament::setCurrentPanel('student');

    Livewire::test(NotificationSettings::class)
        ->assertDontSee(__('notifications.settings.messaging.open_inbox'))
        ->set('data.open_inbox', true)
        ->call('save');

    expect((bool) $student->profile()->value('open_inbox'))->toBeFalse();

    actingAs($this->world->partner);
    Filament::setCurrentPanel('partner');

    Livewire::test(NotificationSettings::class)
        ->assertDontSee(__('notifications.settings.messaging.open_inbox'));
});
