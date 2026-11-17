<?php

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Shared\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Shared\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Shared\Resources\Announcements\Pages\ViewAnnouncement;
use App\Filament\Shared\Resources\Announcements\Widgets\AnnouncementReadReport;
use App\Models\Announcement;
use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * AnnouncementResource in /admin and /teacher (Phases 5-6 contract §8.2): lists scoped per role and institution,
 * create / edit / delete through the service, the view page and its read report.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

function p5ResourceAnnouncement(callable $factory): Announcement
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Announcement => $factory(Announcement::factory()));
}

it('lists the institution and national announcements to administrators and their own to teachers', function (): void {
    $world = $this->world;
    $ownA = p5ResourceAnnouncement(fn ($factory) => $factory->forSpace($world->space['a'])->create(['author_id' => $world->teacher['a']->id]));
    $adminA = p5ResourceAnnouncement(fn ($factory) => $factory->create(['author_id' => $world->admin['a']->id]));
    $national = p5ResourceAnnouncement(fn ($factory) => $factory->national()->create());
    $otherB = p5ResourceAnnouncement(fn ($factory) => $factory->forInstitution($world->b)->create());

    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');
    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$ownA, $adminA, $national])
        ->assertCanNotSeeTableRecords([$otherB]);
    get(AnnouncementResource::getUrl('edit', ['record' => $otherB], panel: 'admin'))->assertNotFound();
    get(AnnouncementResource::getUrl('edit', ['record' => $national], panel: 'admin'))->assertForbidden();

    actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');
    Livewire::test(ListAnnouncements::class)
        ->assertCanSeeTableRecords([$ownA])
        ->assertCanNotSeeTableRecords([$adminA, $national, $otherB]);
    get(AnnouncementResource::getUrl('view', ['record' => $adminA], panel: 'teacher'))->assertNotFound();
    get(AnnouncementResource::getUrl('create', panel: 'teacher'))->assertOk();

    actingAs($world->openTeacher['a']);
    get(AnnouncementResource::getUrl('create', panel: 'teacher'))->assertForbidden();
});

it('creates announcements from the admin form', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'title' => 'إعلان من الإدارة',
            'body' => '<p>نص الإعلان</p>',
            'priority' => AnnouncementPriority::Important->value,
            'audience' => AnnouncementAudience::Space->value,
            'space_id' => $world->space['a']->id,
            'requires_acknowledgement' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $announcement = Announcement::query()->where('title', 'إعلان من الإدارة')->sole();

    expect($announcement)
        ->institution_id->toBe($world->a->id)
        ->author_id->toBe($world->admin['a']->id)
        ->space_id->toBe($world->space['a']->id)
        ->requires_acknowledgement->toBeTrue();

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'title' => 'تاريخ خاطئ',
            'body' => '<p>نص</p>',
            'audience' => AnnouncementAudience::All->value,
            'publish_at' => now()->addDays(2)->toDateTimeString(),
            'expires_at' => now()->addDay()->toDateTimeString(),
        ])
        ->call('create')
        ->assertHasFormErrors(['expires_at']);
});

it('lets teachers create, edit and delete announcements to their space', function (): void {
    $world = $this->world;
    actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'title' => 'إعلان الأستاذ',
            'body' => '<p>موعد الاجتماع</p>',
            'space_id' => $world->space['a']->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $announcement = Announcement::query()->where('title', 'إعلان الأستاذ')->sole();
    expect($announcement->audience)->toBe(AnnouncementAudience::Space);

    Livewire::test(EditAnnouncement::class, ['record' => $announcement->uuid])
        ->fillForm(['title' => 'إعلان الأستاذ المعدّل'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction(DeleteAction::class);

    expect($announcement->fresh())
        ->title->toBe('إعلان الأستاذ المعدّل')
        ->trashed()->toBeTrue();
});

it('shows the read report on the view page', function (): void {
    $world = $this->world;
    $announcement = p5ResourceAnnouncement(fn ($factory) => $factory->forSpace($world->space['a'])->requiringAck()->create(['author_id' => $world->teacher['a']->id]));
    app(AnnouncementService::class)->acknowledge($world->shared['a'], $announcement);

    actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');
    get(AnnouncementResource::getUrl('view', ['record' => $announcement], panel: 'teacher'))
        ->assertOk()
        ->assertSee(__('announcements.admin.report.heading'));

    Livewire::test(AnnouncementReadReport::class, ['record' => $announcement])
        ->assertCanSeeTableRecords([$world->shared['a'], $world->blocked['a'], $world->teacher['a']])
        ->assertCanNotSeeTableRecords([$world->alone['a']])
        ->filterTable('not_acknowledged')
        ->assertCanSeeTableRecords([$world->blocked['a']])
        ->assertCanNotSeeTableRecords([$world->shared['a']]);

    actingAs($world->shared['a']);
    Livewire::test(AnnouncementReadReport::class, ['record' => $announcement])->assertForbidden();

    actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');
    Livewire::test(ViewAnnouncement::class, ['record' => $announcement->uuid])->assertOk();
});
