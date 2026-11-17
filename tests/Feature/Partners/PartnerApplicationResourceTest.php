<?php

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\PartnerApplications\Pages\EditPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ViewPartnerApplication;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Filament\Admin\Widgets\PendingPartnerApplications;
use App\Models\Activity;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\NewPartnerApplication;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * The admin resource of partner applications (contract §7.3): status tabs with pending first, the navigation badge,
 * the view page with every field, typo fixes while pending, deletion and restoration, and the dashboard widget.
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('opens on the pending tab and lists each status in its own tab', function (): void {
    $pending = PartnerApplication::factory()->create();
    $approved = PartnerApplication::factory()->approved()->create();
    $rejected = PartnerApplication::factory()->rejected()->create();

    Livewire::test(ListPartnerApplications::class)
        ->assertOk()
        ->assertSet('activeTab', 'pending')
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$approved, $rejected])
        ->set('activeTab', 'approved')
        ->assertCanSeeTableRecords([$approved])
        ->assertCanNotSeeTableRecords([$pending, $rejected])
        ->set('activeTab', 'rejected')
        ->assertCanSeeTableRecords([$rejected])
        ->set('activeTab', 'all')
        ->assertCanSeeTableRecords([$pending, $approved, $rejected]);
});

it('searches by organisation, contact name and e-mail', function (): void {
    $match = PartnerApplication::factory()->create([
        'organization_name' => 'Coopérative Beni Isguen',
        'contact_name' => 'Hadj Brahim',
        'contact_email' => 'hadj.brahim@example.com',
    ]);
    $other = PartnerApplication::factory()->create();

    foreach (['Isguen', 'Hadj', 'hadj.brahim@'] as $search) {
        Livewire::test(ListPartnerApplications::class)
            ->searchTable($search)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$other]);
    }
});

it('shows the number of pending applications in the navigation', function (): void {
    PartnerApplication::factory()->count(2)->create();
    PartnerApplication::factory()->rejected()->create();

    expect(PartnerApplicationResource::getNavigationBadge())->toBe('2');

    PartnerApplication::query()->delete();

    expect(PartnerApplicationResource::getNavigationBadge())->toBeNull();
});

it('hides the navigation badge from members who cannot list applications', function (): void {
    PartnerApplication::factory()->create();

    $this->actingAs(User::factory()->institutionAdmin()->create());

    expect(PartnerApplicationResource::getNavigationBadge())->toBeNull();
});

it('shows every field of an application, consent included', function (): void {
    $application = PartnerApplication::factory()->create([
        'organization_name' => 'Association Ksar Tafilelt',
        'contact_name' => 'Meriem Hammouda',
        'contact_email' => 'meriem.hammouda@example.com',
        'message' => 'Nous souhaitons accueillir des bénévoles.',
    ]);

    $this->get(PartnerApplicationResource::getUrl('view', ['record' => $application], panel: 'admin'))
        ->assertOk()
        ->assertSee('Association Ksar Tafilelt')
        ->assertSee('Meriem Hammouda')
        ->assertSee('meriem.hammouda@example.com')
        ->assertSee('Nous souhaitons accueillir des bénévoles.')
        ->assertSee($application->consent_version);
});

it('fixes typos of a pending application', function (): void {
    $application = PartnerApplication::factory()->create(['contact_email' => 'typo@exmaple.com']);

    Livewire::test(EditPartnerApplication::class, ['record' => $application->getRouteKey()])
        ->fillForm([
            'organization_name' => 'Fondation Mzab',
            'organization_type' => OrganizationType::Foundation->value,
            'contact_email' => 'Fixed.Address@Example.com',
            'contact_phone' => '+213 29 88 00 00',
            'contact_name_ar' => 'فاطمة الزهراء',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $application->refresh();

    expect($application->organization_name)->toBe('Fondation Mzab')
        ->and($application->organization_type)->toBe(OrganizationType::Foundation)
        ->and($application->contact_email)->toBe('fixed.address@example.com')
        ->and($application->contact_phone)->toBe('+213 29 88 00 00')
        ->and($application->status)->toBe(PartnerApplicationStatus::Pending);
});

it('validates the edited fields', function (): void {
    PartnerApplication::factory()->create(['contact_email' => 'taken@example.com']);
    $application = PartnerApplication::factory()->create();

    Livewire::test(EditPartnerApplication::class, ['record' => $application->getRouteKey()])
        ->fillForm([
            'organization_name' => '',
            'website' => 'ftp://example.com',
            'contact_email' => 'taken@example.com',
            'contact_phone' => 'call me',
            'contact_name_ar' => 'Latin name',
        ])
        ->call('save')
        ->assertHasFormErrors([
            'organization_name' => 'required',
            'website',
            'contact_email' => 'unique',
            'contact_phone',
            'contact_name_ar',
        ]);
});

it('refuses to edit a decided application', function (): void {
    $approved = PartnerApplication::factory()->approved()->create();

    $this->get(PartnerApplicationResource::getUrl('edit', ['record' => $approved], panel: 'admin'))
        ->assertForbidden();
});

it('deletes and restores an application', function (): void {
    $application = PartnerApplication::factory()->create();

    Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
        ->callAction(DeleteAction::class);

    expect($application->refresh()->trashed())->toBeTrue();

    Livewire::test(ViewPartnerApplication::class, ['record' => $application->getRouteKey()])
        ->callAction(RestoreAction::class);

    expect($application->refresh()->trashed())->toBeFalse();
});

it('erases a permanently deleted application with its audit entries and the reviewers\' bell entries', function (string $where): void {
    $erased = PartnerApplication::factory()->create();
    $kept = PartnerApplication::factory()->create();
    $this->admin->notifyNow(new NewPartnerApplication($erased));
    $this->admin->notifyNow(new NewPartnerApplication($kept));
    $erased->delete();

    $entries = fn (PartnerApplication $application): int => Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $application->getMorphClass())
        ->where('subject_id', $application->getKey())
        ->count();

    expect($entries($erased))->toBeGreaterThan(0);

    if ($where === 'view page') {
        Livewire::test(ViewPartnerApplication::class, ['record' => $erased->getRouteKey()])
            ->callAction(ForceDeleteAction::class);
    } else {
        Livewire::test(ListPartnerApplications::class)
            ->set('activeTab', 'all')
            ->filterTable('trashed', true)
            ->callAction(TestAction::make(ForceDeleteAction::getDefaultName())->table($erased));
    }

    $bell = $this->admin->notifications()->get();

    expect(PartnerApplication::withTrashed()->find($erased->id))->toBeNull()
        ->and($entries($erased))->toBe(0)
        ->and($bell)->toHaveCount(1)
        ->and($bell->sole()->data['viewData']['partner_application_uuid'])->toBe($kept->uuid)
        ->and($entries($kept))->toBeGreaterThan(0);
})->with(['view page', 'table']);

it('has no create page: applications come from the public form only', function (): void {
    expect(PartnerApplicationResource::getPages())->not->toHaveKey('create')
        ->and(PartnerApplicationResource::canCreate())->toBeFalse();
});

it('keeps partner applications out of reach of institution administrators, teachers and partners', function (): void {
    $application = PartnerApplication::factory()->create();

    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create())
        ->get(PartnerApplicationResource::getUrl('view', ['record' => $application], panel: 'admin'))
        ->assertForbidden();

    $this->actingAs(createUser(Role::Partner))
        ->get(PartnerApplicationResource::getUrl('index', panel: 'admin'))
        ->assertRedirect('/partner');
});

describe('pending applications widget', function (): void {
    it('lists the pending applications, oldest first', function (): void {
        $older = PartnerApplication::factory()->create(['created_at' => now()->subDays(3)]);
        $newer = PartnerApplication::factory()->create(['created_at' => now()->subDay()]);
        $rejected = PartnerApplication::factory()->rejected()->create();

        expect(PendingPartnerApplications::canView())->toBeTrue();

        Livewire::test(PendingPartnerApplications::class)
            ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
            ->assertCanNotSeeTableRecords([$rejected]);
    });

    it('is shown only to the administrators who review applications', function (): void {
        $this->actingAs(User::factory()->institutionAdmin()->create());

        expect(PendingPartnerApplications::canView())->toBeFalse();

        $this->actingAs(createUser(Role::MediaCell));

        expect(PendingPartnerApplications::canView())->toBeFalse();
    });

    it('approves from the dashboard', function (): void {
        Notification::fake();
        $application = PartnerApplication::factory()->create();

        Livewire::test(PendingPartnerApplications::class)
            ->callAction(TestAction::make('approve')->table($application), data: [
                'name' => ['ar' => 'جمعية تجريبية', 'fr' => null, 'en' => null],
                'type' => OrganizationType::Association->value,
            ])
            ->assertHasNoActionErrors();

        expect($application->refresh()->status)->toBe(PartnerApplicationStatus::Approved);
    });
});
