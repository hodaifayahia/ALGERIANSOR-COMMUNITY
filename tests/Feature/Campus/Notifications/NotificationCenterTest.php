<?php

use App\Filament\Shared\Pages\Notifications\NotificationCenter;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;

/*
 * The notification centre (Phases 5-6 contract §8.1): the member's own notifications, read-state and category
 * filters, open (mark read + follow), mark read, mark all read and clearing old read notifications.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

/**
 * @param  array<string, mixed>  $overrides
 */
function storeCampusNotification(User $user, string $title, string $category = 'community', ?string $url = '/student/spaces', array $overrides = []): DatabaseNotification
{
    $notification = new DatabaseNotification;
    $notification->forceFill([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\Probe',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->getKey(),
        'data' => [
            'title' => $title,
            'body' => 'نص <b>الإشعار</b>',
            'status' => 'info',
            'format' => 'filament',
            'actions' => $url === null ? [] : [['name' => 'open', 'label' => 'عرض', 'url' => $url]],
            'viewData' => ['category' => $category],
        ],
        'read_at' => null,
        ...$overrides,
    ])->save();

    return $notification;
}

function signInToCampusPanel(User $user, string $panel): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

it('opens for the members of every panel', function (string $member, string $panel): void {
    $user = $member === 'partner' ? $this->world->partner : $this->world->{$member}['a'];

    actingAs($user)->get(NotificationCenter::getUrl(panel: $panel))->assertOk();
})->with([
    'student' => ['alone', 'student'],
    'teacher' => ['teacher', 'teacher'],
    'admin' => ['admin', 'admin'],
    'partner' => ['partner', 'partner'],
]);

it('lists only the member own notifications, newest first, 20 per page', function (): void {
    $student = $this->world->alone['a'];

    foreach (range(1, 21) as $index) {
        storeCampusNotification($student, 'إشعار '.$index, overrides: ['created_at' => now()->subMinutes(100 - $index)]);
    }

    storeCampusNotification($this->world->alone['b'], 'إشعار طالب آخر');

    signInToCampusPanel($student, 'student');

    $component = Livewire::test(NotificationCenter::class)
        ->assertSee('إشعار 21')
        ->assertSee('إشعار 2')
        ->assertDontSee('إشعار طالب آخر');

    expect($component->viewData('notifications')->total())->toBe(21)
        ->and($component->viewData('notifications')->count())->toBe(NotificationCenter::PER_PAGE)
        ->and($component->viewData('notifications')->first()->data['title'])->toBe('إشعار 21');
});

it('filters by read state and by category', function (): void {
    $student = $this->world->alone['a'];
    storeCampusNotification($student, 'تعليق جديد', 'community');
    storeCampusNotification($student, 'فعالية قادمة', 'events', overrides: ['read_at' => now()]);
    storeCampusNotification($student, 'إعلان عاجل', 'announcements');

    signInToCampusPanel($student, 'student');

    Livewire::test(NotificationCenter::class)
        ->assertViewHas('unreadCount', 2)
        ->set('filter', 'unread')
        ->assertSee('تعليق جديد')
        ->assertSee('إعلان عاجل')
        ->assertDontSee('فعالية قادمة')
        ->set('filter', 'all')
        ->set('category', 'events')
        ->assertSee('فعالية قادمة')
        ->assertDontSee('تعليق جديد')
        ->assertDontSee('إعلان عاجل')
        ->set('category', 'unknown')
        ->assertSee('تعليق جديد');
});

it('sanitises the stored title and body', function (): void {
    $student = $this->world->alone['a'];
    storeCampusNotification($student, 'عنوان <script>alert(1)</script>');

    signInToCampusPanel($student, 'student');

    Livewire::test(NotificationCenter::class)
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertSeeHtml('<b>الإشعار</b>');
});

it('marks an item read and follows its link when opened', function (): void {
    $student = $this->world->alone['a'];
    $notification = storeCampusNotification($student, 'تعليق جديد', url: '/student/spaces');

    signInToCampusPanel($student, 'student');

    Livewire::test(NotificationCenter::class)
        ->call('open', $notification->id)
        ->assertRedirect('/student/spaces');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('never follows a link to another site', function (): void {
    $student = $this->world->alone['a'];
    $external = storeCampusNotification($student, 'رابط خارجي', url: 'https://evil.example/phish');
    $protocolRelative = storeCampusNotification($student, 'رابط آخر', url: '//evil.example/phish');

    signInToCampusPanel($student, 'student');

    Livewire::test(NotificationCenter::class)
        ->call('open', $external->id)
        ->assertNoRedirect()
        ->call('open', $protocolRelative->id)
        ->assertNoRedirect();

    expect($external->fresh()->read_at)->not->toBeNull()
        ->and(NotificationCenter::actionUrl($protocolRelative))->toBeNull()
        ->and(NotificationCenter::actionUrl(storeCampusNotification($student, 'داخلي', url: url('/student/events'))))->toBe(url('/student/events'));
});

it('marks one or all of the member notifications read, never another member notifications', function (): void {
    $student = $this->world->alone['a'];
    $first = storeCampusNotification($student, 'أول');
    $second = storeCampusNotification($student, 'ثانٍ');
    $foreign = storeCampusNotification($this->world->shared['a'], 'لغيري');

    signInToCampusPanel($student, 'student');

    $component = Livewire::test(NotificationCenter::class)
        ->call('markRead', $first->id)
        ->call('markRead', $foreign->id)
        ->call('open', $foreign->id)
        ->assertNoRedirect();

    expect($first->fresh()->read_at)->not->toBeNull()
        ->and($second->fresh()->read_at)->toBeNull()
        ->and($foreign->fresh()->read_at)->toBeNull();

    $component->callAction('markAllRead');

    expect($second->fresh()->read_at)->not->toBeNull()
        ->and($foreign->fresh()->read_at)->toBeNull();
});

it('deletes only the member read notifications older than 90 days', function (): void {
    $student = $this->world->alone['a'];
    $oldRead = storeCampusNotification($student, 'قديم مقروء', overrides: ['read_at' => now()->subDays(95), 'created_at' => now()->subDays(100)]);
    $oldUnread = storeCampusNotification($student, 'قديم غير مقروء', overrides: ['created_at' => now()->subDays(100)]);
    $recentRead = storeCampusNotification($student, 'حديث مقروء', overrides: ['read_at' => now()]);
    $foreignOld = storeCampusNotification($this->world->shared['a'], 'قديم لغيري', overrides: ['read_at' => now()->subDays(95), 'created_at' => now()->subDays(100)]);

    signInToCampusPanel($student, 'student');

    Livewire::test(NotificationCenter::class)->callAction('clearOld');

    expect(DatabaseNotification::query()->whereKey($oldRead->id)->exists())->toBeFalse()
        ->and(DatabaseNotification::query()->whereKey($oldUnread->id)->exists())->toBeTrue()
        ->and(DatabaseNotification::query()->whereKey($recentRead->id)->exists())->toBeTrue()
        ->and(DatabaseNotification::query()->whereKey($foreignOld->id)->exists())->toBeTrue();
});

it('shows an empty state', function (): void {
    signInToCampusPanel($this->world->partner, 'partner');

    Livewire::test(NotificationCenter::class)
        ->assertSee(__('notifications.center.empty.heading'));
});
