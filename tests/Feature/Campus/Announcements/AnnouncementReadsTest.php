<?php

use App\Filament\Shared\Pages\Announcements\Announcements;
use App\Filament\Shared\Widgets\ActiveAnnouncements;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Support\Announcements\AnnouncementEraser;
use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Reading side (Phases 5-6 contract §6, §8.1, §8.3, §8.4, §10): reads and acknowledgements, read report counts and the
 * pending list, the member page, the dashboard widget, the private attachment route, isolation and the eraser.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->service = app(AnnouncementService::class);
});

function p5ReadsAnnouncement(callable $factory): Announcement
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Announcement => $factory(Announcement::factory()));
}

it('records reads idempotently and acknowledgements for the audience only', function (): void {
    $world = $this->world;
    $announcement = p5ReadsAnnouncement(fn ($factory) => $factory->forSpace($world->space['a'])->requiringAck()->create());
    $plain = p5ReadsAnnouncement(fn ($factory) => $factory->create());

    $this->service->markRead($world->shared['a'], $announcement);
    $this->service->markRead($world->shared['a'], $announcement);
    $this->service->markRead($world->alone['a'], $announcement);
    $this->service->acknowledge($world->shared['a'], $announcement);
    $this->service->acknowledge($world->blocked['a'], $announcement);

    expect(AnnouncementRead::query()->where('announcement_id', $announcement->id)->count())->toBe(2)
        ->and(AnnouncementRead::query()->where('user_id', $world->shared['a']->id)->value('acknowledged_at'))->not->toBeNull();

    expect(fn () => $this->service->acknowledge($world->alone['a'], $announcement))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->service->acknowledge($world->shared['a'], $plain))->toThrow(AuthorizationException::class);

    expect($this->service->readSummary($announcement))->toBe(['audience' => 3, 'read' => 2, 'acknowledged' => 2])
        ->and($this->service->pendingAcknowledgementQuery($announcement)->pluck('users.id')->all())->toBe([$world->teacher['a']->id]);
});

it('shows the targeted announcements on the member page, urgent first, with read and acknowledge', function (): void {
    $world = $this->world;
    $normal = p5ReadsAnnouncement(fn ($factory) => $factory->create(['title' => 'إعلان عادي']));
    $urgent = p5ReadsAnnouncement(fn ($factory) => $factory->national()->urgent()->requiringAck()->create(['title' => 'إعلان عاجل']));
    $other = p5ReadsAnnouncement(fn ($factory) => $factory->forInstitution($world->b)->create(['title' => 'إعلان مؤسسة أخرى']));
    $scheduled = p5ReadsAnnouncement(fn ($factory) => $factory->scheduled()->create(['title' => 'إعلان مجدول']));

    actingAs($world->shared['a']);
    Filament::setCurrentPanel('student');

    expect(Announcements::getNavigationBadge())->toBe('1');

    $page = Livewire::test(Announcements::class)
        ->assertOk()
        ->assertSeeInOrder(['إعلان عاجل', 'إعلان عادي'])
        ->assertDontSee('إعلان مؤسسة أخرى')
        ->assertDontSee('إعلان مجدول')
        ->call('open', $urgent->uuid)
        ->assertSet('a', $urgent->uuid)
        ->assertSee(__('announcements.actions.acknowledge'))
        ->call('acknowledge', $urgent->uuid)
        ->assertNotified(__('announcements.flash.acknowledged'))
        ->assertSee(__('announcements.acknowledged_on', ['date' => now()->translatedFormat('j F Y')]));

    expect(AnnouncementRead::query()->where('announcement_id', $urgent->id)->where('user_id', $world->shared['a']->id)->whereNotNull('acknowledged_at')->exists())->toBeTrue()
        ->and(Announcements::getNavigationBadge())->toBeNull();

    $page->call('open', $other->uuid)->assertSet('a', '')
        ->call('open', $scheduled->uuid)->assertSet('a', '');

    expect(AnnouncementRead::query()->whereIn('announcement_id', [$other->id, $scheduled->id])->exists())->toBeFalse();

    Livewire::withQueryParams(['a' => $normal->uuid])->test(Announcements::class)->assertSet('a', $normal->uuid);
    expect(AnnouncementRead::query()->where('announcement_id', $normal->id)->where('user_id', $world->shared['a']->id)->exists())->toBeTrue();
});

it('lists the latest targeted announcements in the dashboard widget', function (): void {
    $world = $this->world;
    p5ReadsAnnouncement(fn ($factory) => $factory->requiringAck()->create(['title' => 'إعلان للوحة']));
    p5ReadsAnnouncement(fn ($factory) => $factory->forInstitution($world->b)->create(['title' => 'إعلان مؤسسة أخرى']));

    actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');

    expect(ActiveAnnouncements::canView())->toBeTrue();
    Livewire::test(ActiveAnnouncements::class)
        ->assertSee('إعلان للوحة')
        ->assertSee(__('announcements.needs_ack'))
        ->assertDontSee('إعلان مؤسسة أخرى');

    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');
    expect(ActiveAnnouncements::canView())->toBeFalse();
});

it('serves attachments to members who can view the announcement only', function (): void {
    Storage::fake('local');
    $world = $this->world;
    $announcement = p5ReadsAnnouncement(fn ($factory) => $factory->forSpace($world->space['a'])->create());
    $media = CurrentInstitution::instance()->runUnrestricted(fn (): Media => $announcement
        ->addMediaFromString("%PDF-1.4\n%دليل\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")
        ->usingFileName('guide.pdf')
        ->toMediaCollection(Announcement::ATTACHMENTS_COLLECTION));

    expect($media->disk)->toBe('local');

    actingAs($world->shared['a']);
    get(route('announcements.files.show', $media->uuid))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

    actingAs($world->admin['a']);
    get(route('announcements.files.show', $media->uuid))->assertOk();

    foreach ([$world->alone['a'], $world->shared['b'], $world->admin['b']] as $user) {
        actingAs($user);
        get(route('announcements.files.show', $media->uuid))->assertNotFound();
    }

    $announcement->delete();
    actingAs($world->shared['a']);
    get(route('announcements.files.show', $media->uuid))->assertNotFound();
});

it('erases the member reads, keeps authored announcements and exports acknowledgements', function (): void {
    $world = $this->world;
    $announcement = p5ReadsAnnouncement(fn ($factory) => $factory->requiringAck()->create([
        'title' => 'إعلان للتصدير',
        'author_id' => $world->teacher['a']->id,
    ]));
    $this->service->acknowledge($world->shared['a'], $announcement);

    $eraser = app(AnnouncementEraser::class);
    $export = $eraser->exportMember($world->shared['a']);

    expect($export['acknowledged'][0]['title'])->toBe('إعلان للتصدير')
        ->and($export['read_count'])->toBe(1);

    $eraser->eraseMember($world->shared['a']);
    $eraser->eraseMember($world->teacher['a']);

    expect(AnnouncementRead::query()->where('user_id', $world->shared['a']->id)->exists())->toBeFalse()
        ->and(Announcement::withoutGlobalScopes()->find($announcement->id)?->author_id)->toBeNull();
});
