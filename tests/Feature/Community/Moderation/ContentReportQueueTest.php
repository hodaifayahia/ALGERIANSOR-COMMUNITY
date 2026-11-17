<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Filament\Admin\Resources\ContentReports\ContentReportResource;
use App\Filament\Admin\Resources\ContentReports\Pages\ListContentReports;
use App\Filament\Admin\Resources\ContentReports\Pages\ViewContentReport;
use App\Models\ContentReport;
use App\Models\Post;
use App\Support\Community\ReportService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The admin reports queue (Phase 4 contract §8.3, §10, §14): who opens it, institution isolation, the open-reports
 * badge, the view page and the resolution actions on every open report of the item.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    Filament::setCurrentPanel('admin');

    $reports = app(ReportService::class);
    $world = $this->world;

    $this->reportA = $reports->report($world->outsider['a'], $world->posts['a']['discussion'], ReportReason::Spam, 'إعلان');
    $this->secondA = $reports->report($world->muted['a'], $world->posts['a']['discussion'], ReportReason::Hate);
    $this->commentA = $reports->report($world->outsider['a'], $world->comments['a']['question'], ReportReason::Harassment);
    $this->reportB = $reports->report($world->outsider['b'], $world->posts['b']['discussion'], ReportReason::Spam);
});

it('opens the queue to administrators only', function (): void {
    $world = $this->world;

    foreach ([$world->owner['a'], $world->student['a'], $world->partner] as $user) {
        actingAs($user);
        get(ContentReportResource::getUrl('index', panel: 'admin'))->assertRedirect();
    }

    actingAs($world->admin['a']);
    get(ContentReportResource::getUrl('index', panel: 'admin'))->assertOk()->assertSee(__('moderation.admin.navigation'));
    get(ContentReportResource::getUrl('view', ['record' => $this->reportA], panel: 'admin'))->assertOk();
});

it('lists the reports of the administrator’s institution only, open ones by default', function (): void {
    $world = $this->world;
    $resolved = ContentReport::factory()->against($world->posts['a']['question'], $world->outsider['a'])->resolved()->create();

    actingAs($world->admin['a']);

    Livewire::test(ListContentReports::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$this->reportA, $this->secondA, $this->commentA])
        ->assertCanNotSeeTableRecords([$this->reportB, $resolved])
        ->assertTableColumnHidden('institution.name')
        ->assertTableColumnStateSet('target_open_reports', 2, $this->reportA)
        ->filterTable('status', ReportStatus::Dismissed->value)
        ->assertCanSeeTableRecords([$resolved]);

    expect(ContentReportResource::getNavigationBadge())->toBe('3');

    actingAs($world->national);

    Livewire::test(ListContentReports::class)
        ->assertCanSeeTableRecords([$this->reportA, $this->reportB]);
});

it('answers 404 for a report of another institution', function (): void {
    actingAs($this->world->admin['a']);

    Livewire::test(ViewContentReport::class, ['record' => $this->reportB->getRouteKey()])->assertNotFound();
});

it('shows the reported item and all its reports on the view page', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);

    Livewire::test(ViewContentReport::class, ['record' => $this->reportA->getRouteKey()])
        ->assertOk()
        ->assertSee($world->open['a']->name)
        ->assertSee($world->student['a']->display_name)
        ->assertSee('إعلان')
        ->assertSee(ReportReason::Hate->getLabel())
        ->assertActionVisible('dismiss')
        ->assertActionVisible('hide')
        ->assertActionVisible('remove')
        ->assertActionVisible('banAuthor');
});

it('dismisses every open report of the item and makes an automatically hidden item visible again', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $post->forceFill(['hidden_at' => now(), 'hidden_by' => null])->save();

    actingAs($world->admin['a']);

    Livewire::test(ViewContentReport::class, ['record' => $this->reportA->getRouteKey()])
        ->callAction('dismiss', data: ['note' => 'لا مخالفة'])
        ->assertHasNoActionErrors();

    expect($post->fresh()->hidden_at)->toBeNull()
        ->and($this->reportA->fresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($this->secondA->fresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($this->secondA->fresh()->resolution_note)->toBe('لا مخالفة')
        ->and($this->commentA->fresh()->status)->toBe(ReportStatus::Open);
});

it('hides or removes the item from the queue table and actions its reports', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);

    Livewire::test(ListContentReports::class)
        ->callAction(TestAction::make('hide')->table($this->reportA), data: ['note' => 'إعلان مخالف'])
        ->assertHasNoActionErrors();

    expect($world->posts['a']['discussion']->fresh()->hidden_by)->toBe($world->admin['a']->id)
        ->and($this->secondA->fresh()->status)->toBe(ReportStatus::Actioned);

    Livewire::test(ListContentReports::class)
        ->callAction(TestAction::make('remove')->table($this->commentA))
        ->assertHasNoActionErrors();

    expect($world->comments['a']['question']->fresh()->trashed())->toBeTrue()
        ->and($this->commentA->fresh()->status)->toBe(ReportStatus::Actioned);
});

it('hides the resolution actions once a report is resolved', function (): void {
    actingAs($this->world->admin['a']);
    $this->reportA->forceFill(['status' => ReportStatus::Dismissed, 'resolved_at' => now()])->save();

    Livewire::test(ViewContentReport::class, ['record' => $this->reportA->getRouteKey()])
        ->assertActionHidden('dismiss')
        ->assertActionHidden('hide')
        ->assertActionHidden('remove');
});

it('bans the author from the space and hides the item', function (): void {
    $world = $this->world;
    actingAs($world->admin['a']);

    Livewire::test(ViewContentReport::class, ['record' => $this->reportA->getRouteKey()])
        ->callAction('banAuthor')
        ->assertHasNoActionErrors();

    expect(Post::withoutInstitutionScope()->find($world->posts['a']['discussion']->id)->hidden_at)->not->toBeNull()
        ->and($this->reportA->fresh()->status)->toBe(ReportStatus::Actioned)
        ->and($world->student['a']->can('view', $world->open['a']->fresh()))->toBeFalse();
});
