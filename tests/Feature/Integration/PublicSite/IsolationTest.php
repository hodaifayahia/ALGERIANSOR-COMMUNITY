<?php

use App\Enums\Locale;
use App\Enums\PublicMetric;
use App\Enums\Role;
use App\Enums\SectionType;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\PublicPages\Pages\EditPublicPage;
use App\Filament\Admin\Resources\PublicPages\RelationManagers\SectionsRelationManager;
use App\Filament\Admin\Widgets\ContentToFillWidget;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\User;
use App\Notifications\PublicSite\NewContactMessage;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Stats\PublicStats;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;
use Tests\Feature\Integration\PublicSite\Support\PublicSiteJourney;

/*
 * Phase 3 isolation (contract §13.1 Integrator, §17.12, ADR P3-L/P3-M): on the two-institution fixture of the Phase 2
 * isolation suite, members of institution B never change what the public site shows (every cached build and the
 * statistics are platform-wide whoever fills a cold cache), their public submissions are national, and B's institution
 * administrator holds no Phase 3 permission, reaches no Phase 3 admin surface and sees no Phase 3 audit entry.
 */

beforeEach(function (): void {
    Sleep::fake();
    Filament::setCurrentPanel('admin');

    $this->world = TwoInstitutions::create();
    PublicSiteJourney::seedSite();

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        // Public partners, a hidden one and an inactive one: only the first two are platform-wide public partners.
        Organization::factory()->public()->count(2)->create();
        Organization::factory()->create(['is_public' => false]);
        Organization::factory()->public()->inactive()->create();

        // Every fixture member browses in Arabic, so no explicit-choice redirect changes the page (ADR P3-A).
        User::withoutInstitutionScope()->update(['locale' => Locale::Ar->value]);
    });

    $this->freezeTime();
});

/**
 * The page's sections as a cold-cache visitor sees them.
 *
 * @return list<array<string, mixed>>
 */
function coldSections(string $path, ?User $visitor): array
{
    Cache::flush();
    auth()->guard('web')->logout();

    $test = test();

    if ($visitor !== null) {
        $test->actingAs($visitor);
    }

    $response = $test->get($path)->assertOk();
    auth()->guard('web')->logout();

    return PublicSiteJourney::sections($response);
}

it('shows institution B\'s members the guest\'s platform-wide pages, whoever fills a cold cache', function (string $path): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    $guest = coldSections($path, null);

    foreach ([$world->student['b'], $world->teacher['b'], $world->admin['b']] as $member) {
        expect(coldSections($path, $member))->toEqual($guest, "{$path} built for {$member->email} differs from the guest's");

        // The cache the member filled is then served to a guest unchanged.
        Cache::flush();
        $this->actingAs($member)->get($path)->assertOk();
        auth()->guard('web')->logout();

        expect(PublicSiteJourney::sections($this->get($path)->assertOk()))->toEqual($guest);
    }
})->with(PublicSiteJourney::PUBLIC_PATHS);

it('stores platform-wide statistics when a member of B triggers the cold cache', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    Cache::flush();
    $guestSnapshot = app(PublicStats::class)->snapshot()->toArray('ar');

    Cache::flush();
    $response = $this->actingAs($world->student['b'])->get('/impact')->assertOk();

    $stored = app(PublicStats::class)->snapshot();
    $shown = collect(PublicSiteJourney::section($response, 'live_impact')['data']['metrics'] ?? [])->keyBy('key');

    expect($shown->get('members')['value'] ?? null)->toBe($stored->metric(PublicMetric::Members))
        ->and($shown->get('partners')['value'] ?? null)->toBe(2);
    $members = CurrentInstitution::instance()->runUnrestricted(
        fn (): int => User::withoutInstitutionScope()->whereNotNull('institution_id')->count(),
    );

    expect($stored->toArray('ar'))->toEqual($guestSnapshot)
        ->and($stored->metric(PublicMetric::Partners))->toBe(2)
        // Both institutions' active members count, more than B alone holds.
        ->and($stored->metric(PublicMetric::Members))->toBeGreaterThan(count($world->membersOf('b')))
        ->and($stored->metric(PublicMetric::Members))->toBeLessThanOrEqual($members);
});

it('stores a B student\'s contact message and subscription nationally and tells only the national inbox', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;
    Notification::fake();

    $this->actingAs($world->student['b'])
        ->from('/contact')
        ->post('/contact', PublicSiteJourney::contactPayload(['email' => $world->student['b']->email]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/contact');

    $this->from('/')
        ->post('/newsletter', PublicSiteJourney::newsletterPayload(['email' => $world->student['b']->email]))
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $message = ContactMessage::query()->sole();

    expect($message->user_id)->toBe($world->student['b']->id)
        ->and($message->getAttributes())->not->toHaveKey('institution_id')
        ->and(NewsletterSubscriber::query()->where('email', $world->student['b']->email)->exists())->toBeTrue();

    Notification::assertSentTo($world->national, NewContactMessage::class);
    Notification::assertNotSentTo([$world->admin['b'], $world->otherAdmin['b'], $world->admin['a'], $world->student['b']], NewContactMessage::class);

    $entries = Activity::query()->withoutGlobalScopes()
        ->whereIn('subject_type', [$message->getMorphClass(), (new NewsletterSubscriber)->getMorphClass()])
        ->get();

    expect($entries)->not->toBeEmpty();
    $entries->each(fn (Activity $entry) => expect($entry->institution_id)->toBeNull());
});

it('gives B\'s institution administrator no Phase 3 permission', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    $granted = RoleModel::findByName(Role::InstitutionAdmin->value)->permissions->pluck('name')->all();

    expect(array_intersect($granted, PublicSiteJourney::phaseThreePermissions()))->toBe([])
        ->and(array_intersect($world->admin['b']->getAllPermissions()->pluck('name')->all(), PublicSiteJourney::phaseThreePermissions()))->toBe([])
        ->and(array_intersect(RoleModel::findByName(Role::Partner->value)->permissions->pluck('name')->all(), PublicSiteJourney::phaseThreePermissions()))->toBe([]);
});

it('refuses every Phase 3 admin surface to B\'s institution administrator', function (Closure $url): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    $this->actingAs($world->admin['b'])->get($url())->assertForbidden();
})->with(PublicSiteJourney::adminSurfaces());

it('hides the content-to-fill widget and every Phase 3 audit entry from B\'s institution administrator', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    // A national administrator edits the site: the entries are national-only (P3-L).
    $world->viewAsNational($world->b);
    $faq = PageSection::query()->where('type', SectionType::Faq->value)->firstOrFail();
    $faq->update(['is_visible' => false]);

    $entries = Activity::query()->withoutGlobalScopes()->where('log_name', 'website')->get();
    expect($entries)->not->toBeEmpty();
    $entries->each(fn (Activity $entry) => expect($entry->institution_id)->toBeNull());

    auth()->guard('web')->logout();
    CurrentInstitution::instance()->forget();
    $this->actingAs($world->admin['b']);

    expect(ContentToFillWidget::canView())->toBeFalse();

    Livewire::test(ListActivities::class)
        ->assertOk()
        ->assertCanNotSeeTableRecords($entries);
});

it('publishes for guests the section a national administrator edits while viewing B, as a national entry', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;
    $home = PublicPage::query()->where('key', 'home')->firstOrFail();
    $faq = PageSection::query()->where('public_page_id', $home->id)->where('type', SectionType::Faq->value)->firstOrFail();

    expect(PublicSiteJourney::types($this->get('/')->assertOk()))->toContain('faq');

    $world->viewAsNational($world->b);

    Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $home, 'pageClass' => EditPublicPage::class])
        ->call('updateTableColumnState', 'is_visible', (string) $faq->id, false);

    expect($faq->fresh()?->is_visible)->toBeFalse();

    auth()->guard('web')->logout();
    CurrentInstitution::instance()->forget();

    expect(PublicSiteJourney::types($this->get('/')->assertOk()))->not->toContain('faq');

    $entry = Activity::query()->withoutGlobalScopes()
        ->where('subject_type', $faq->getMorphClass())
        ->where('subject_id', $faq->id)
        ->latest('id')
        ->firstOrFail();

    expect($entry->institution_id)->toBeNull()
        ->and($entry->causer_id)->toBe($world->national->id);
});
